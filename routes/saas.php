<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () { return redirect()->route('saas.tenants.index'); });
Route::get('/login', 'Saas\AuthController@form')->name('saas.login');
Route::post('/login', 'Saas\AuthController@login')->middleware('throttle:5,1,saas-authcontroller-login');
Route::middleware('saas.auth')->group(function () {
    Route::get('/security/mfa', 'Saas\MfaController@form')->name('saas.mfa.form');
    Route::post('/security/mfa', 'Saas\MfaController@verify')->middleware('saas.mfa.throttle:5,1')->name('saas.mfa.verify');
    Route::get('/security/mfa/continue', 'Saas\MfaController@resume')->name('saas.mfa.continue');
    Route::get('/security/recovery-codes', 'Saas\MfaController@codes')->name('saas.recovery.codes');
    Route::get('/administrators', 'Saas\PlatformAdminController@index')->middleware('saas.permission:admins.manage')->name('saas.admins.index');
    Route::post('/administrators', 'Saas\PlatformAdminController@store')->middleware(['saas.permission:admins.manage', 'saas.stepup', 'throttle:5,1,saas-platformadmincontroller-store'])->name('saas.admins.store');
    Route::patch('/administrators/{id}', 'Saas\PlatformAdminController@update')->middleware(['saas.permission:admins.manage', 'saas.stepup', 'throttle:10,1,saas-platformadmincontroller-update'])->name('saas.admins.update');
    Route::delete('/administrators/{id}', 'Saas\PlatformAdminController@destroy')->middleware(['saas.permission:admins.manage', 'saas.stepup', 'throttle:5,1,saas-platformadmincontroller-destroy'])->where('id', '[0-9]+')->name('saas.admins.destroy');
    Route::get('/security/events', 'Saas\PlatformAdminController@events')->middleware('saas.permission:admins.manage')->name('saas.security.events');
    Route::get('/settings/modules', 'Saas\PlanModuleController@index')->middleware('saas.permission:modules.defaults')->name('saas.modules.index');
    Route::post('/settings/modules', 'Saas\PlanModuleController@save')->middleware(['saas.permission:modules.defaults', 'saas.stepup', 'throttle:10,1,saas-modules-save'])->name('saas.modules.save');
    Route::get('/settings/cloudflare', 'Saas\CloudflareController@index')->middleware('saas.permission:dns.read')->name('saas.cloudflare.index');
    Route::post('/settings/cloudflare', 'Saas\CloudflareController@save')->middleware(['saas.permission:dns.configure', 'saas.stepup', 'throttle:10,1,saas-cloudflarecontroller-save'])->name('saas.cloudflare.save');
    Route::post('/settings/cloudflare/test', 'Saas\CloudflareController@test')->middleware(['saas.permission:dns.read', 'throttle:5,1,saas-cloudflarecontroller-test'])->name('saas.cloudflare.test');
    Route::get('/tenants', 'Saas\TenantController@index')->middleware('saas.permission:tenants.view')->name('saas.tenants.index');
    Route::get('/tenants/setup-status', 'Saas\TenantController@setupStatus')->middleware(['saas.permission:tenants.view', 'throttle:60,1,saas-tenant-setup-status'])->name('saas.tenants.setup-status');
    Route::get('/tenants/{id}', 'Saas\TenantController@show')->middleware('saas.permission:tenants.view')->where('id', '[0-9]+')->name('saas.tenants.show');
    Route::post('/tenants', 'Saas\TenantController@store')->middleware(['saas.permission:tenants.create', 'saas.stepup', 'throttle:10,1,saas-tenantcontroller-store'])->name('saas.tenants.store');
    Route::post('/tenants/{id}/operations', 'Saas\TenantController@operation')->middleware(['saas.stepup', 'throttle:10,1,saas-tenantcontroller-operation'])->name('saas.tenants.operation');
    Route::post('/tenants/{id}/operations/{operationId}/cancel', 'Saas\TenantController@cancelOperation')->middleware(['saas.stepup', 'throttle:10,1,saas-operation-cancel'])->name('saas.tenants.operation.cancel');
    Route::patch('/tenants/{id}', 'Saas\TenantController@update')->middleware('saas.stepup')->name('saas.tenants.update');
    Route::delete('/tenants/{id}', 'Saas\TenantController@destroy')->middleware(['saas.permission:tenants.delete', 'saas.stepup', 'throttle:5,1,saas-tenantcontroller-destroy'])->where('id', '[0-9]+')->name('saas.tenants.destroy');
    Route::post('/logout', 'Saas\AuthController@logout')->name('saas.logout');
});
