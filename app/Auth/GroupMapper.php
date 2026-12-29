<?php

/**
 * GroupMapper - maps the groups an identity provider reports to Heratio
 * groups at each sign-in, for LDAP, OpenID Connect and SAML (heratio#1531,
 * the last part of heratio#1474 item 3).
 *
 * Decision of Dr Johan Pieterse, 29 December 2026: off by default, per
 * provider. The map has one "provider group = Heratio group" per line.
 * Only the Heratio groups named in the map are managed: a person gains the
 * mapped groups their provider groups give and loses mapped groups they no
 * longer hold; every other membership is left alone. The administrator,
 * authenticated and anonymous groups can never be mapped, so administrator
 * rights stay a decision made in Heratio and the local administrator login
 * cannot be taken away by the provider.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace App\Auth;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgSettings\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GroupMapper
{
    /** root, anonymous, authenticated, administrator */
    public const PROTECTED_GROUPS = [1, 98, 99, 100];

    /** The attribute or claim read when none is set. */
    public const DEFAULT_ATTRIBUTE = ['ldap' => 'memberOf', 'oidc' => 'groups', 'saml' => ''];

    public function __construct(private SettingsService $settings) {}

    /** The attribute or claim that holds the groups, or '' when mapping is off for this provider. */
    public function attribute(string $provider): string
    {
        if ($this->setting($provider.'GroupMapEnabled') !== '1') {
            return '';
        }

        return $this->setting($provider.'GroupAttribute') ?: (self::DEFAULT_ATTRIBUTE[$provider] ?? '');
    }

    /**
     * Bring the person's mapped Heratio groups in line with the groups the
     * provider reported. Does nothing when mapping is off.
     *
     * @param  array<int, mixed>  $providerGroups  values as the provider sent them
     */
    public function apply(string $provider, User $user, array $providerGroups): void
    {
        if ($this->attribute($provider) === '') {
            return;
        }
        $map = self::parse($this->setting($provider.'GroupMap'))['map'];
        if ($map === []) {
            return;
        }
        $held = [];
        foreach ($providerGroups as $value) {
            foreach (self::keys((string) $value) as $key) {
                $held[$key] = true;
            }
        }
        $managed = array_unique(array_merge(...array_values($map)));
        $wanted = [];
        foreach ($map as $key => $ids) {
            if (isset($held[$key])) {
                array_push($wanted, ...$ids);
            }
        }
        $wanted = array_unique($wanted);
        $current = DB::table('acl_user_group')->where('user_id', $user->id)->whereIn('group_id', $managed)->pluck('group_id')->map(fn ($g) => (int) $g)->all();
        $add = array_values(array_diff($wanted, $current));
        $remove = array_values(array_diff($current, $wanted));
        if ($add === [] && $remove === []) {
            return;
        }
        DB::transaction(function () use ($user, $add, $remove) {
            foreach ($add as $groupId) {
                DB::table('acl_user_group')->insert(['user_id' => $user->id, 'group_id' => $groupId]);
            }
            if ($remove !== []) {
                DB::table('acl_user_group')->where('user_id', $user->id)->whereIn('group_id', $remove)->delete();
            }
        });
        AclService::forgetUserCaches((int) $user->id);
        Log::info("[{$provider}] group mapping changed Heratio groups", ['user_id' => $user->id, 'added' => $add, 'removed' => $remove]);
    }

    /**
     * Read a map. Each non-empty line is "provider group = Heratio group",
     * where the Heratio group is its name or number; lines starting with #
     * are notes.
     *
     * @return array{map: array<string, array<int, int>>, errors: array<int, string>}
     */
    public static function parse(string $text): array
    {
        $groups = DB::table('acl_group as g')
            ->leftJoin('acl_group_i18n as i', fn ($j) => $j->on('i.id', '=', 'g.id')->where('i.culture', 'en'))
            ->get(['g.id', 'i.name']);
        $byName = [];
        $ids = [];
        foreach ($groups as $g) {
            $ids[(int) $g->id] = true;
            if ($g->name !== null) {
                $byName[mb_strtolower(trim($g->name))] = (int) $g->id;
            }
        }

        $map = [];
        $errors = [];
        foreach (preg_split('/\R/', $text) ?: [] as $n => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $pos = strrpos($line, '=');
            $left = $pos === false ? '' : trim(substr($line, 0, $pos));
            $right = $pos === false ? '' : mb_strtolower(trim(substr($line, $pos + 1)));
            $id = ctype_digit($right) && isset($ids[(int) $right]) ? (int) $right : ($byName[$right] ?? null);
            if ($left === '' || $right === '') {
                $errors[] = __('Line :n is not "provider group = Heratio group".', ['n' => $n + 1]);
            } elseif ($id === null) {
                $errors[] = __('Line :n: there is no Heratio group ":group".', ['n' => $n + 1, 'group' => $right]);
            } elseif (in_array($id, self::PROTECTED_GROUPS, true)) {
                $errors[] = __('Line :n: the :group group cannot be mapped; it is set in Heratio only.', ['n' => $n + 1, 'group' => $right]);
            } else {
                $map[mb_strtolower($left)][] = $id;
            }
        }

        return ['map' => array_map('array_unique', $map), 'errors' => $errors];
    }

    /**
     * The keys a reported group matches: the value itself and, for an LDAP
     * distinguished name such as cn=Staff,ou=Groups,dc=example,dc=org, also
     * its first value (staff), so either can be written in the map.
     *
     * @return array<int, string>
     */
    private static function keys(string $value): array
    {
        $value = mb_strtolower(trim($value));
        if ($value === '') {
            return [];
        }
        $keys = [$value];
        if (preg_match('/^[a-z][a-z0-9-]*=([^,]+),/i', $value, $m)) {
            $keys[] = trim($m[1]);
        }

        return $keys;
    }

    private function setting(string $name): string
    {
        return trim((string) ($this->settings->getSetting($name, null, 'en') ?? ''));
    }
}
