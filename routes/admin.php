<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\OrganizationalUnitController;
use App\Http\Controllers\Admin\ProjectMembershipController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('administration')->name('admin.')->group(function () {
    Route::get('project-memberships', [ProjectMembershipController::class, 'index'])->name('project-memberships.index');
    Route::get('project-memberships/{project}/edit', [ProjectMembershipController::class, 'edit'])->name('project-memberships.edit');
    Route::post('project-memberships/{project}/members', [ProjectMembershipController::class, 'store'])->name('project-memberships.store');
    Route::delete('project-memberships/{project}/members/{member}', [ProjectMembershipController::class, 'destroy'])->name('project-memberships.destroy');

    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::put('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
    Route::resource('roles', RoleController::class)->except(['show', 'destroy']);
    Route::resource('organizations', OrganizationalUnitController::class)->only(['index', 'store', 'update']);
    Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
});
