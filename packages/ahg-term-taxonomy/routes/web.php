<?php

use AhgTermTaxonomy\Controllers\TermController;
use AhgTermTaxonomy\Controllers\TermEditController;
use AhgTermTaxonomy\Controllers\TermSkosController;
use Illuminate\Support\Facades\Route;

Route::get('/taxonomy/index', [TermController::class, 'taxonomyIndex'])->name('taxonomy.index');
Route::get('/taxonomy/index/id/{id}', [TermController::class, 'taxonomyIndexById']);
Route::get('/taxonomy/{id}', [TermController::class, 'taxonomyIndexById'])->name('taxonomy.show')->where('id', '[0-9]+');

Route::middleware('auth')->group(function () {
    Route::get('/taxonomy/browse', [TermController::class, 'taxonomyIndex'])->name('taxonomy.browse');
    Route::get('/taxonomy/list', [TermController::class, 'taxonomyIndex'])->name('taxonomy.list');
});

Route::get('/term/browse', [TermController::class, 'browse'])->name('term.browse');

Route::middleware('auth')->group(function () {
    Route::get('/term/add', [TermEditController::class, 'create'])->name('term.create')->middleware('acl:createTerm'); // #1349 align GET form with its write verb
    Route::post('/term/store', [TermEditController::class, 'store'])->name('term.store')->middleware('acl:createTerm');
    Route::get('/term/{slug}/edit', [TermEditController::class, 'edit'])->name('term.edit')->middleware('acl:update'); // #1349
    Route::put('/term/{slug}', [TermEditController::class, 'update'])->name('term.update')->middleware('acl:update');
    Route::post('/term/{slug}/move-taxonomy', [TermEditController::class, 'moveTaxonomy'])->name('term.move-taxonomy')->middleware('acl:update'); // #1534
    Route::post('/term/{slug}/merge', [TermEditController::class, 'merge'])->name('term.merge')->middleware('acl:delete'); // #1533
    Route::get('/term/{slug}/delete', [TermEditController::class, 'confirmDelete'])->name('term.confirmDelete')->middleware('acl:delete'); // #1349
    Route::delete('/term/{slug}', [TermEditController::class, 'destroy'])->name('term.destroy')->middleware('acl:delete');
});

Route::get('/term/autocomplete', [TermController::class, 'autocomplete'])->name('term.autocomplete');
Route::get('/taxonomy/autocomplete', [TermController::class, 'taxonomyAutocomplete'])->name('taxonomy.autocomplete');

// SKOS import/export - must be registered BEFORE the {slug} catch-all
Route::middleware('auth')->group(function () {
    Route::match(['get', 'post'], '/term/import/skos', [TermSkosController::class, 'importSkos'])->name('term.import.skos')->middleware('acl:createTerm'); // #1349 bulk vocab mutation must carry the same ACL grant as term.store
});

// Legacy + multi-format SKOS export (#661 Phase 2)
// The unsuffixed endpoint defaults to RDF/XML for backward compatibility.
Route::get('/term/export/skos', [TermSkosController::class, 'exportSkos'])->name('term.export.skos');
Route::get('/term/export/skos/rdf-xml', [TermSkosController::class, 'exportSkos'])
    ->defaults('format', 'rdfxml')->name('term.export.skos.rdfxml');
Route::get('/term/export/skos/turtle', [TermSkosController::class, 'exportSkos'])
    ->defaults('format', 'turtle')->name('term.export.skos.turtle');
Route::get('/term/export/skos/ntriples', [TermSkosController::class, 'exportSkos'])
    ->defaults('format', 'ntriples')->name('term.export.skos.ntriples');
Route::get('/term/export/skos/jsonld', [TermSkosController::class, 'exportSkos'])
    ->defaults('format', 'jsonld')->name('term.export.skos.jsonld');

// #743 Term parity actions ported from PSIS.
// Both routes are registered BEFORE the {slug} catch-all so the slug
// resolver does not swallow "related-authorities" or "taxonomy".
Route::get('/term/{slug}/related-authorities', [TermController::class, 'relatedAuthorities'])
    ->name('term.relatedAuthorities');
Route::get('/term/taxonomy/{taxonomyId}/tree', [TermController::class, 'treeView'])
    ->whereNumber('taxonomyId')
    ->name('term.treeView');

Route::get('/term/{slug}', [TermController::class, 'show'])->name('term.show');

// heratio#1847: place details - dated names, dated hierarchy, coordinates, authority match.
Route::get('/term/{slug}/place', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'show'])->name('term.place');
Route::middleware(['auth', 'acl:update'])->group(function () {
    Route::post('/term/{slug}/place/names', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'addName'])->name('term.place.names.add');
    Route::delete('/term/{slug}/place/names/{name}', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'removeName'])->name('term.place.names.remove')->where('name', '[0-9]+');
    Route::post('/term/{slug}/place/parents', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'addParent'])->name('term.place.parents.add');
    Route::delete('/term/{slug}/place/parents/{parent}', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'removeParent'])->name('term.place.parents.remove')->where('parent', '[0-9]+');
    Route::post('/term/{slug}/place/coordinates', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'coordinates'])->name('term.place.coordinates');
    Route::post('/term/{slug}/place/match', [\AhgTermTaxonomy\Controllers\PlaceController::class, 'acceptMatch'])->name('term.place.match');
});
