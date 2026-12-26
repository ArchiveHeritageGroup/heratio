<?php
/**
 * Heratio - EU AI Act Article 12 compliance package wiring.
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Providers;

use AhgAiCompliance\Console\Commands\AnnexIvCommand;
use AhgAiCompliance\Console\Commands\HaltCommand;
use AhgAiCompliance\Console\Commands\InstallKeyCommand;
use AhgAiCompliance\Console\Commands\PruneCommand;
use AhgAiCompliance\Console\Commands\RiskMonitorCommand;
use AhgAiCompliance\Console\Commands\VerifyInferenceLogCommand;
use AhgAiCompliance\Services\AiRiskService;
use AhgAiCompliance\Services\InferenceLogger;
use AhgAiCompliance\Services\KeyResolver;
use AhgAiCompliance\Services\OversightService;
use AhgAiCompliance\Storage\EloquentChainStore;
use AhgInferenceReceipts\KeyPair;
use AhgInferenceReceipts\ReceiptChain;
use AhgInferenceReceipts\Signer;
use AhgInferenceReceipts\Storage\ChainStore;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;
use AhgCore\Support\Concerns\RunsInstallSqlFile;

final class AhgAiComplianceServiceProvider extends ServiceProvider
{
    use RunsInstallSqlFile;

    public function register(): void
    {
        $this->app->singleton(KeyResolver::class, fn ($app) => new KeyResolver());

        $this->app->singleton(ChainStore::class, function ($app) {
            return new EloquentChainStore();
        });

        $this->app->singleton(Signer::class, function ($app) {
            [$kp, $created] = KeyPair::loadOrCreate(\AhgCore\Support\SigningKeyPath::secret(), \AhgCore\Support\SigningKeyPath::public());
            if ($created) {
                $app->make(KeyResolver::class)->register($kp->kid(), $kp->publicKey(), active: true);
            }
            return new Signer($kp);
        });

        $this->app->singleton(ReceiptChain::class, function ($app) {
            $store = $app->make(ChainStore::class);
            $signer = $app->make(Signer::class);
            $resolver = $app->make(KeyResolver::class);

            return new ReceiptChain(
                $store,
                $signer,
                static fn (string $kid): ?string => $resolver->publicKey($kid),
            );
        });

        $this->app->singleton(InferenceLogger::class, function ($app) {
            return new InferenceLogger($app->make(ReceiptChain::class));
        });

        $this->app->singleton(AiRiskService::class, function ($app) {
            return new AiRiskService($app->make(InferenceLogger::class));
        });

        $this->app->singleton(OversightService::class, function ($app) {
            return new OversightService($app->make(InferenceLogger::class));
        });

        $this->app->register(\AhgAiCompliance\Evidence\EvidenceServiceProvider::class); // heratio#1850
    }

    /**
     * Returns true when the key on disk is safe to sign with (absent, or not
     * compromised), after replacing it if it was compromised.
     */
    public static function replaceCompromisedKey($app, ?string $secretPath = null, ?string $publicPath = null): bool
    {
        try {
            $secretPath ??= \AhgCore\Support\SigningKeyPath::secret();
            $publicPath ??= \AhgCore\Support\SigningKeyPath::public();
            if (! file_exists($secretPath) || ! \Illuminate\Support\Facades\Schema::hasTable('ai_inference_key')) {
                return true;
            }
            // Before the compromise migration has run we cannot tell: check again next request.
            if (! \Illuminate\Support\Facades\Schema::hasColumn('ai_inference_key', 'compromised_at')) {
                return false;
            }
            $resolver = $app->make(KeyResolver::class);
            $current = KeyPair::loadFrom($secretPath);
            if (! $resolver->isCompromised($current->kid())) {
                return true;
            }
            $resolver->recordCompromised($current->kid(), $current->publicKey(), 'Private key was published in the public source repository. Replaced by an install-unique key at start-up.');
            $fresh = KeyPair::generate();
            $fresh->saveTo($secretPath, $publicPath);
            $resolver->register($fresh->kid(), $fresh->publicKey(), active: true);
            $app->forgetInstance(Signer::class);
            \Illuminate\Support\Facades\Log::warning('Inference signing key '.$current->kid().' is marked compromised; replaced by '.$fresh->kid().'.');

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Could not replace a compromised inference signing key: '.$e->getMessage());

            return false;
        }
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'ahg-ai-compliance');
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');

        // SECURITY: an install still holding a key marked compromised (the key
        // published in the source repository) replaces it with a fresh,
        // install-unique key before anything signs with it. Every signer
        // (inference log, audit chain, C2PA, federation) reads this file.
        \AhgCore\Support\ReleaseOnce::run('inference-key-not-compromised', fn () => self::replaceCompromisedKey($this->app));

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallKeyCommand::class,
                VerifyInferenceLogCommand::class,
                PruneCommand::class,
                RiskMonitorCommand::class,
                AnnexIvCommand::class,
                HaltCommand::class,
            ]);

            try {
                if (!Schema::hasTable('ai_inference_log') || !Schema::hasTable('ai_inference_key')) {
                    $this->runInstallSqlFile(__DIR__ . '/../../database/install.sql');
                }
                if (!Schema::hasTable('ai_risk_register') || !Schema::hasTable('ai_risk_incident')) {
                    $this->runInstallSqlFile(__DIR__ . '/../../database/install-risk-register.sql');
                    $this->app->make(AiRiskService::class)->seedIfEmpty();
                }
                if (!Schema::hasTable('ai_model_registry')) {
                    // Issue #725 - EU AI Act Article 11 / Annex IV model registry.
                    // Seed rows are baked into install-model-registry.sql via INSERT IGNORE.
                    $this->runInstallSqlFile(__DIR__ . '/../../database/install-model-registry.sql');
                }
                if (!Schema::hasTable('ai_oversight_policy')
                    || !Schema::hasTable('ai_operator_attestation')
                    || !Schema::hasTable('ai_review_decision')) {
                    // Issue #726 - EU AI Act Article 14 human oversight tables.
                    $this->runInstallSqlFile(__DIR__ . '/../../database/install-oversight.sql');
                    $this->app->make(OversightService::class)->seedIfEmpty();
                }
                if (!Schema::hasTable('ai_system')) {
                    // #1281 - EU AI Act system inventory + risk tiering (Art. 6 / 52).
                    $this->runInstallSqlFile(__DIR__ . '/../../database/install-system-inventory.sql');
                }
            } catch (Throwable $e) {
                // Boot must never abort. The CI path covers this via
                // `php artisan migrate`-style smoke after fresh install.
                // See reference_ci_schema_hastable.md for the single-try
                // pattern.
            }
        }
    }

}
