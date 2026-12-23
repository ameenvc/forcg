<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomFieldController;
use Illuminate\Support\Facades\Mail;
use App\Mail\TestEmail;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

if (config('tenancy.enabled')) {
    Route::get('/{directory}/{path}', 'Saas\TenantFileController@show')
        ->where('directory', 'storage|files|uploads')->where('path', '.*')
        ->name('tenant.file');
}

// Example Routes
// Route::get('/', 'Auth\LoginController@showLoginForm');
Route::post('/ajaxAllUsers', 'UserController@ajaxShowAllUsers')->name('ajaxAllUsers');
// Route::get('/', 'UserController@checkLogin')->name('getlogin');
Route::get('/', function () {
    return redirect('/user/home');
})->name('getlogin');



Route::match(['get', 'post'], '/user/login', 'Auth\LoginController@login')->name('auth.login');
// Route::view('/login','auth.login');
ROute::view('user/register', 'auth.register');
Route::match(['get', 'post'], '/dashboard', function () {
    return view('dashboard');
});

//2fa setup
Route::get('/2fa/sendOtpToMail', 'Auth\TwoFactorController@sendOtpToMail')->name('2fa.sendOtpToMail');
Route::post('/2fa/verifyMailOtp', 'Auth\TwoFactorController@verifyMailOtp')->name('2fa.verifyMailOtp');
Route::get('/2fa/setup', 'Auth\TwoFactorController@setup2fa')->name('2fa.setup');
Route::post('/2fa/setup', 'Auth\TwoFactorController@setupComplete')->name('2fa.setup.post');
Route::post('/2fa/login', 'Auth\TwoFactorController@login')->name('2fa.login.post');
Route::post('/2fa/userEnableDisable2FA', 'Auth\TwoFactorController@userEnableDisable2FA')->name('2fa.userEnableDisable2FA.post');

Route::get('/2fa/setupPage', 'Auth\TwoFactorController@setup2faPage')->name('2fa.setupPage');
Route::post('/2fa/verify', function (Request $request)  {
    $redirectUrl = session()->pull('2fa_redirect_url', '/user/home');
    return redirect($redirectUrl);
})->name('2fa.verify')->middleware(['auth:web,admin', '2fa']);


//register new user
// Check if employee ID is unique
Route::get('/check-employee-id', 'Auth\RegisterController@checkEmployeeId');
Route::post('/user/register', 'Auth\RegisterController@create')->name('user.register');
Route::get('/user/send-registration-email','Auth\RegisterController@sendRegistrationEmail')->name('send.registration.email');
///route for blocking sighUp
Route::get('user/registration/hold', function () {
    return view('auth/regblock');
})->name('blockregister');

Route::view('/pages/slick', 'pages.slick');
Route::view('/pages/datatables', 'pages.datatables');
Route::view('/pages/blank', 'pages.blank');

Route::get('/admin/enable-disable-module/{ids}', 'AdminController@showEnableModulePage')->name('admin.enable_disable_module');
Route::post('/admin/enable-disable-module','AdminController@submitEnableModulePage')->name('admin.submit_enable_disable_module');

//success login of user/admin/superadmin
Route::get('/admin/home', 'AdminController@index')->name('admin.successlogin');
Route::get('/admin/data-integrations', 'DataIntegrationsController@index')->name('admin.data-integrations');
Route::post('/admin/data-integrations/vendors/preview', 'DataIntegrationsController@previewVendors')
    ->middleware('throttle:3,1')->name('admin.data-integrations.vendors.preview');
Route::get('/admin/data-integrations/templates/{destination}', 'DataIntegrationsController@template')
    ->where('destination', 'employees|customers|vendors')->name('admin.data-integrations.template');
Route::get('/user/dashboard', 'UserController@userdashboardindex')->name('user.successlogin');
Route::get('/user/home', 'UserController@index')->name('user');
Route::get('/user/modules', 'UserController@modules')->name('user.modules');
Route::get('/user/audit-readiness', 'AuditReadinessController@index')->name('audit.readiness.index');
Route::post('/user/audit-readiness', 'AuditReadinessController@store')->name('audit.readiness.store');
Route::get('/user/audit-readiness/{id}', 'AuditReadinessController@show')->where('id', '[0-9]+')->name('audit.readiness.show');
Route::post('/user/audit-readiness/{id}', 'AuditReadinessController@update')->where('id', '[0-9]+')->name('audit.readiness.update');
Route::get('/user/audit-readiness/{id}/system-status', 'AuditReadinessController@systemStatus')->where('id', '[0-9]+')->middleware('throttle:12,1')->name('audit.readiness.system-status');
Route::redirect('/user/audit-management/readiness', '/user/audit-readiness');
Route::get('/user/audit-management/readiness/{id}', 'AuditReadinessController@legacyShow')->where('id', '[0-9]+');

Route::get('/user/score', 'UserController@scoring')->name('user.score');
Route::get('/user/score/evidence', 'EsgEvidenceController@index')->name('esg.evidence.index');
Route::post('/user/score/evidence', 'EsgEvidenceController@store');
Route::get('/user/score/evidence/template', 'EsgEvidenceController@template');
Route::post('/user/score/evidence/import', 'EsgEvidenceController@import');
Route::post('/user/score/evidence/{id}/review', 'EsgEvidenceController@review');
Route::post('/user/score/evidence/{id}/withdraw', 'EsgEvidenceController@withdraw');
Route::get('/user/score/evidence/{id}/download', 'EsgEvidenceController@download');

Route::get('/superadmin/home', 'SuperAdminController@index')->name('superadmin.successlogin')->middleware('auth:superadmin');

//logout for each type of user
Route::get('user/logout', 'UserController@logout')->name('user.logout');
Route::get('admin/logout', 'AdminController@logout')->name('admin.logout');
Route::get('superadmin/logout', 'SuperAdminController@logout')->name('superadmin.logout');
Route::get('profile/edit', 'ProfileController@legacyProfile')->name('profile.edit');
Route::post('profile/update', 'ProfileController@update')->name('profile.update');
Route::post('profile/linkedin/connect', 'LinkedinConnectionController@connect')->name('profile.linkedin.connect');
Route::get('profile/linkedin/callback', 'LinkedinConnectionController@callback')->name('profile.linkedin.callback');
Route::post('profile/linkedin/disconnect', 'LinkedinConnectionController@disconnect')->name('profile.linkedin.disconnect');
Route::post('profile/linkedin/publish', 'LinkedinConnectionController@publish')->name('profile.linkedin.publish');
Route::get('profile/remove-avatar', 'ProfileController@removeAvatar')->name('profile.removeAvatar');

//Profile pic updation
Route::get('user/profile', 'ProfileController@userProfile')->name('user.profile');
Route::post('/user/updateProfile', 'UserController@updateProfile');
Route::get('user/profile/remove-avatar/{id}', 'UserController@remove_avatar')->name('user.remove.avatar');
Route::get('admin/update_profile', 'ProfileController@adminProfile')->name('admin.profile');
Route::post('/admin/updateProfile', 'AdminController@updateProfile');
Route::get('admin/profile/remove-avatar/{id}', 'AdminController@remove_avatar')->name('admin.remove.avatar');
//My Board
Route::get('/user/module-notifications', [App\Http\Controllers\UserController::class,'moduleNotifications'])
    ->middleware(['auth:web,admin','mfa','throttle:20,1'])->name('user.module-notifications');
Route::get('user/my-board',[App\Http\Controllers\UserController::class,'myBoard'])->name('user.my-board');

//for admin to login as user using user privilege button
Route::get('/admin/user', 'UserController@modules')->name('adminuser')->middleware('auth:admin');

//Auth::routes(['verify' => true]);
Auth::routes();

Route::get('dashboard', [AuthController::class, 'dashboard'])->middleware(['auth', 'is_verify_email']);
Route::get('account/verify/{token}', 'Auth\AuthController@verifyAccount')->name('user.verify');
Route::get('check-session', 'Auth\AuthController@checkSession');

Route::get('/home', 'HomeController@index')->name('home');

//Super admin Routes
Route::post('/superadmin/module/emergency-trial', 'EmergencyTrialController@setMode')
    ->middleware('auth:superadmin')->name('superadmin.emergency.trial');
Route::get('/superadmin/module/enabledisable', 'SuperAdminController@enadismoduleview')->name('superadmin.edmodules')->middleware('auth:superadmin');
Route::get('/superadmin/custom-fields', 'SuperAdminController@showCustomFieldPage')->name('superadmin.custom_fields');
Route::post('/superadmin/custom-fields-update', 'SuperAdminController@updateCustomFieldEnadisable')->name('superadmin.custom_fields_enadisable');
Route::post('/superadmin/module/enadisconfirm', 'SuperAdminController@enadisconfirm')->name('superadmin.disenaconfirm');
Route::get('/superadmin/user/logs', 'SuperAdminController@viewlogs')->name('superadmin.logs');
Route::post('/superadmin/searchlogs', 'SuperAdminController@searchlogs')->name('superadmin.searchlogs');
Route::post('/superadmin/searchactivity', 'SuperAdminController@searchactivity')->name('superadmin.searchactivity');
Route::get('/superadmin/manage/companysize', 'SuperAdminController@compsize')->name('superadmin.compsize');
Route::post('/superadmin/update/companysize', 'SuperAdminController@updatecompsize')->name('superadmin.upcomsize');
Route::get('/superadmin/control/devicelogins', 'SuperAdminController@DevicelogsView')->name('superadmin.contlogins');
Route::post('/superadmin/control/loginsupdate', 'SuperAdminController@DevicelogsUpdate')->name('superadmin.updatelogins');
Route::get('superadmin/viewactivity', 'SuperAdminController@viewactivity')->name('superadmin.activity');
Route::get('superadmin/moduleoverview', 'SuperAdminController@moduleoverview')->name('superadmin.modoverview');
Route::post('/superadmin/moduleoverviewfilter', 'SuperAdminController@moduleoverviewfilter')->name('superadmin.modfilter');
Route::get('superadmin/error/logs', 'SuperAdminController@errorLogs')->name('superadmin.errorLogs');

Route::post('superadmin/delete/logs', 'SuperAdminController@deletelogs')->name('superadmin.dellogs');
Route::get('superadmin/data/backup', 'BackupController@databackup')->name('superadmin.databackup');
Route::get('/admin/data/backup', 'BackupController@databackup')->name('admin.databackup');
Route::post('backup/create', 'BackupController@create');
Route::get('backup/download/{file_name}', 'BackupController@download');
Route::get('backup/delete/{file_name}', 'BackupController@delete');
Route::post('backup/restore/DataBase', 'BackupController@restoredb')->name('backup/restore');

Route::post('/restorefiles', 'BackupController@restorefile')->name('backup/restorefile');
//superadmin route for email settings
Route::get('/superadmin/email/settings', 'SuperAdminController@getOldEmailSetting')->name('superadmin.getoldemailsetting');
Route::post('/superadmin/update/email/settings', 'SuperAdminController@updateNewEmailSetting')->name('updateemailsettings');

//route for lisence activation
Route::post('superadmin/code/generate', 'SuperAdminController@generate')->name('generate');
Route::post('superadmin/code/complete', 'SuperAdminController@activationComplete')->name('activationComplete');

//master reset and password reset routes of superadmin
Route::get('superadmin/masterreset/confirm', 'SuperAdminController@confirmMasterRest')->name('master.resetConfirm');
Route::get('superadmin/masterreset/backupfiles', 'SuperAdminController@fileBackup')->name('master.fileBackup');
Route::post('superadmin/masterreset/Confirmation', 'SuperAdminController@MasterReset')->name('master.masterreset');
Route::post('superadmin/masterreset/getcode', 'SuperAdminController@getCode')->name('getcode');
Route::get('superadmin/masterreset/initreset', 'SuperAdminController@initReset')->name('superadmin.initreset');
Route::get('/confirmation', 'Auth\ResetPasswordController@SuperadminResetConfrmCancel')->name('confirmed');
//view userlist page in user dashboard in user login
Route::get('/user/viewuserlist', 'UserController@viewusers');
//admin routes
//admin change password
Route::get('profile/password_and_security', 'ProfileController@passwordAndSecurity')->name('profile.passwordAndSecurity');
Route::post('profile/change_password', 'ProfileController@changePassword')->name('profile.changePassword');
Route::get('admin/change/password', 'AdminController@changePasswordpage');
Route::post('admin/change/password/confirm', 'AdminController@changePassword')->name('admin.changepassword');

//Change Password
Route::get('user/change/password', 'UserController@changePasswordpage');

//Change Password for Admin
// Route::get('admin/change/password',function(){
// return view('auth/passwords/changepassadmin');
// });
Route::post('user/change/password/confirm', 'UserController@changePassword')->name('user.changepassword');

//User registration approvals
Route::get('user/approval', 'AdminController@approveReg')->name('app.view');
Route::post('user/approval/accept', 'AdminController@approveaccept')->name('accept.approval');
Route::post('user/approval/reject', 'AdminController@approvereject')->name('reject.approval');
Route::get('/admin/viewUsers', 'AdminController@viewUsers')->name('admin.viewUsers');
Route::post('/admin/restoreUser/{id}', 'AdminController@restoreUser')->name('admin.restoreUser');
Route::post('/admin/restoreMultipleUsers', 'AdminController@restoreMultipleUsers')->name('admin.restoreMultipleUsers');
Route::post('/admin/permanentDeleteUser/{id}', 'AdminController@permanentDeleteUser')->name('admin.permanentDeleteUser');
Route::get('/admin/showResponsibilities/{id}', 'AdminController@showResponsibilities')->name('admin.showResponsibilities');
Route::post('/admin/postResponsibilities', 'AdminController@postResponsibilities')->name('admin.postResponsibilities');
Route::get('/admin/AddDetails', 'AdminController@AddDetails');

Route::post('/admin/updateDetails', 'AdminController@updateDetails');

Route::get('/admin/displayeditUsers', 'AdminController@displayeditUsers');
Route::post('/admin/updateUser', 'AdminController@updateUser');

Route::get('/admin/CarryUserID', 'AdminController@CarryUserID');
Route::post('/admin/ajaxDept', 'AdminController@ajaxDept')->name('admin.ajaxDept');
Route::post('/admin/ajaxAuditor', 'AdminController@ajaxAuditor')->name('admin.ajaxAuditor');

Route::get('/admin/removeUser', 'AdminController@removeUser');
Route::get('/admin/manageRoles', 'AdminController@manageRoles');
Route::post('/admin/manageroles', 'AdminController@updateUserRoles');

Route::get('/admin/user-delete/{id}', 'AdminController@userdelete')->name('admin.user.delete');

//--------------------- Department ------------------------------//
Route::get('/admin/viewDepartments', 'AdminController@viewDepartments');
Route::post('/admin/displaydepartmentcodeajax', 'AdminController@displaydepartmentcodeajax')->name('admin.displaydepartmentcodeajax');
Route::post('/admin/savedepartmentsajax', 'AdminController@savedepartmentsajax')->name('admin.savedepartmentsajax');
//--------------Department Divisions,Subdivions,Locations in department page starts ------------------------------//
//---------------------Divisions listing in department page------------------------------//
Route::post('/admin/department/selectdivisiondetails', 'AdminController@selectdivisiondetails')->name('admin.selectdivisiondetails');
Route::post('/admin/department/selectsubdivisiondetails', 'AdminController@selectsubdivisiondetails')->name('admin.selectsubdivisiondetails');
Route::post('/admin/department/geteditdivisiondetails', 'AdminController@geteditdivisiondetails')->name('admin.geteditdivisiondetails');
Route::post('/admin/department/updatedeptdivisions', 'AdminController@updatedeptdivisionajax')->name('admin.updatedeptdivisionajax');
Route::get('/admin/department/deletedeptdivisions/{id}', 'AdminController@deletedeptdivisions')->name('admin.deletedeptdivisions');
//---------------------Subdivisions listing in department page------------------------------//
Route::post('/admin/department/insertdeptsubdivisions', 'AdminController@insertdeptsubdivisionajax')->name('admin.insertdeptsubdivisionajax');
Route::post('/admin/department/geteditsubdivisiondetails', 'AdminController@geteditsubdivisiondetails')->name('admin.geteditsubdivisiondetails');
Route::post('/admin/department/updatedeptsubdivisions', 'AdminController@updatedeptsubdivisionajax')->name('admin.updatedeptsubdivisionajax');
Route::get('/admin/department/deletedeptsubdivisions/{id}', 'AdminController@deletedeptsubdivisions')->name('admin.deletedeptsubdivisions');
//---------------------Locations listing in department page------------------------------//
Route::post('/admin/department/selectlocationdetails', 'AdminController@selectlocationdetails')->name('admin.selectlocationdetails');
Route::post('/admin/department/insertdeptlocations', 'AdminController@insertdeptlocationajax')->name('admin.insertdeptlocationajax');
Route::post('/admin/department/geteditlocationdetails', 'AdminController@geteditlocationdetails')->name('admin.geteditlocationdetails');
Route::post('/admin/department/updatedeptlocations', 'AdminController@updatedeptlocationajax')->name('admin.updatedeptlocationajax');
Route::get('/admin/department/deletedeptlocations/{id}', 'AdminController@deletedeptlocations')->name('admin.deletedeptlocations');

//-------------- Department Divisions,Subdivions,Locations in department page ends ------------------------------//

Route::get('/admin/departmentAreas', 'AdminController@departmentAreas')->name('admin.departmentAreas');
//--------------------- Department Divisions ------------------------------//
Route::get('/admin/departmentDivisions', 'AdminController@departmentDivisions')->name('admin.departmentDivisions');
Route::post('/admin/addDepartmentDivisions', 'AdminController@addDepartmentDivisions')->name('admin.departmentDivisions.add');
Route::post('/admin/ajaxDepartmentDivisions/{id}', 'AdminController@ajaxDepartmentDivisions')->name('admin.ajaxDepartmentDivisions');
Route::post('/admin/departmentDivisions/edit/{id}', 'AdminController@editDepartmentDivisions')->name('admin.departmentDivisions.edit');
Route::get('/admin/departmentDivisions/delete/{id}', 'AdminController@deleteDivision')->name('admin.departmentDivisions.delete');
Route::post('/admin/departmentDivisions/addArea', 'AdminController@addAreasToADivision')->name('admin.departmentDivisions.addArea');
Route::get('/admin/departmentDivisions/getDivisionsOfDepartment/{id}', 'AdminController@getDivisionsOfADepartment')->name('admin.departmentDivisions.getDivisions');
Route::get('/admin/departmentDivisions/getAreasOfDivision/{id}', 'AdminController@getAreasOfADivision')->name('admin.departmentDivisions.getAreasOfADivision');
//--------------------- End: Department Divisions ------------------------------//
//---------------------- Area --------------------------------------------------//
Route::post('/admin/areas/edit/{id}', 'AdminController@EditArea')->name('admin.areas.edit');
Route::get('/admin/areas/delete/{id}', 'AdminController@DeleteArea')->name('admin.areas.delete');
Route::get('/admin/areas/getAreasOfDepartment/{id}', 'AdminController@getAreasOfADepartment')->name('admin.departmentAreas.getAreas');
//---------------------- End: Area --------------------------------------------------//

//---------------------- Standard -------------------------------------------------------//
Route::get('/admin/standards', 'StandardsRegisterController@index')->name('admin.standards');
// Route::get('/admin/standards/ajaxLocationDepartments/{id}', 'AdminController@ajaxLocationDepartments')->name('admin.standards.ajaxLocationDepartments');
// Route::get('/admin/standards/ajaxLocationDivisions/{id}', 'AdminController@ajaxLocationDivisions')->name('admin.standards.ajaxLocationDivisions');
// Route::get('/admin/standards/ajaxLocationAreas/{id}', 'AdminController@ajaxLocationAreas')->name('admin.standards.ajaxLocationAreas');
// Route::post('/admin/standards/add', 'AdminController@storeLocation')->name('admin.standards.add');
// Route::get('/admin/standards/delete/{id}', 'AdminController@deleteLocation')->name('admin.standards.delete');
// Route::post('/admin/standards/edit/{id}', 'AdminController@editLocation')->name('admin.standards.edit');
//---------------------- End: Standard --------------------------------------------------//

//---------------------- Location -------------------------------------------------------//
Route::get('/admin/locations', 'AdminController@indexLocations')->name('admin.locations');
Route::get('/admin/locations/ajaxLocationDepartments/{id}', 'AdminController@ajaxLocationDepartments')->name('admin.locations.ajaxLocationDepartments');
Route::get('/admin/locations/ajaxLocationDivisions/{id}', 'AdminController@ajaxLocationDivisions')->name('admin.locations.ajaxLocationDivisions');
Route::get('/admin/locations/ajaxLocationAreas/{id}', 'AdminController@ajaxLocationAreas')->name('admin.locations.ajaxLocationAreas');
Route::post('/admin/locations/add', 'AdminController@storeLocation')->name('admin.locations.add');
Route::get('/admin/locations/delete/{id}', 'AdminController@deleteLocation')->name('admin.locations.delete');
Route::post('/admin/locations/edit/{id}', 'AdminController@editLocation')->name('admin.locations.edit');
//---------------------- End: Location --------------------------------------------------//
Route::post('/admin/ajaxDepartmentAreas/{id}', 'AdminController@ajaxDepartmentAreas')->name('admin.ajaxDepartmentAreas');
Route::get('/admin/editDepartment', 'AdminController@editDepartment');
Route::post('/admin/updateDepartment', 'AdminController@updateDepartment');
Route::get('/admin/CarryDepartmentID', 'AdminController@CarryDepartmentID');
Route::get('/admin/removeDepartment', 'AdminController@removeDepartment');
Route::get('/admin/searchedDepartment', 'AdminController@searchedDepartment');
Route::post('/admin/searchedDepartment', 'AdminController@searchedDepartment');
//Route::post('/admin/addDepartment', 'AdminController@addDepartment');
Route::get('/admin/addhodassistants', 'AdminController@addhodassist');
Route::post('/admin/inserthodassts', 'AdminController@inserthodasst');

//---------------------- Enable disable departments -------------------------------------------------------//
Route::post('/admin/departments/enable-disable/{id}', 'AdminController@enabledisabledepartment')->name('admin.dept.enable.disable');
//---------------------- End: Enable disable departments --------------------------------------------------//
//Route::get('/testm', 'AdminController@testm');
//calibration

//secondary admin
Route::get('/admin/viewAdmins', 'AdminController@viewAdmins');
Route::get('/admin/editDepartment', 'AdminController@editDepartment');
Route::post('/admin/updateDepartment', 'AdminController@updateDepartment');
Route::get('/admin/CarryAdminID', 'AdminController@CarryAdminID');
Route::get('/admin/removeAdmin', 'AdminController@removeAdmin');
Route::get('/admin/searchedDepartment', 'AdminController@searchedDepartment');
Route::post('/admin/searchedDepartment', 'AdminController@searchedDepartment');
Route::post('/admin/addAdmin', 'AdminController@addAdmin');
//doctype

//admin doc types
Route::get('/admin/doctypes', 'AdminController@doctypes');
Route::post('/admin/doctypes-code', 'AdminController@generateDoctypeCode')->name('admin.doctype.code');
Route::post('/admin/doctypes-code-validation', 'AdminController@validateDoctypeCode')->name('admin.doctype.validation.code');
Route::get('/admin/{id}/editdoctype', 'AdminController@editdoctype')->name('admin.editdoctype');
Route::post('/admin/{id}/updatedoctype', 'AdminController@updatedoctype')->name('admin.updatedoctype');
Route::get('/admin/removedoctype', 'AdminController@removedoctype');
Route::get('/admin/searcheddoctype', 'AdminController@searcheddoctype');
Route::post('/admin/searcheddoctype', 'AdminController@searcheddoctype');
Route::post('/admin/adddoctype', 'AdminController@adddoctype')->name('admin.adddoctype');
Route::post('/admin/reorderdoctypes', 'AdminController@reorderDoctypes')->name('admin.reorderdoctypes');

//calibration

Route::get('/admin/viewfreq', 'AdminController@viewfreq');
Route::post('/admin/addfreq', 'AdminController@addfreq');
Route::get('/admin/removefreq', 'AdminController@removefreq');
Route::get('/admin/calibrationlist', 'AdminController@calibrationdetails');
Route::get('/admin/addcalibration', 'AdminController@addcalibrationlist');
Route::post('/admin/upload/caldetails', 'AdminController@insertcal');
Route::post('/admin/multiplecalaction', 'AdminController@multiplecalaction');
Route::post('/admin/calinstupdate', 'AdminController@updateallcal')->name('updatecalmastinst');
Route::get('/admin/calibration/calibration-field-configuration', 'Admin\Calibration\CalibrationFieldConfigurationController@index')->name('admin.calibration.calibrationFieldConfiguration');
Route::post('/admin/calibration/calibration-field-configuration', 'Admin\Calibration\CalibrationFieldConfigurationController@store')->name('admin.calibration.saveCalibrationFieldConfiguration');

//corrective type

Route::get('/admin/editTypeCorAction', 'AdminController@editTypeCorAction');
Route::post('/admin/updateType', 'AdminController@updateType');
Route::post('/admin/{typeId}/manage-workflow-modification', 'AdminController@updateManageWorkflowFlag')->name('admin.update.manage.workflow');

Route::post('/admin/updateTypeCorAction', 'AdminController@updateTypeCorAction');
Route::get('/admin/removeType', 'AdminController@removeType');
Route::get('/admin/removeTypeCorAction', 'AdminController@removeTypeCorAction');
Route::get('/admin/searchedType', 'AdminController@searchedType');
Route::post('/admin/searchedType', 'AdminController@searchedType');
Route::post('/admin/addType', 'AdminController@addType')->name('admin.addType');

Route::get('/admin/usermanage', 'AdminController@usermanage');

//audit type
Route::get('/admin/viewTypes', 'AdminController@viewTypes');
Route::get('/admin/editType', 'AdminController@editType');
Route::get('/admin/editisoclauses', 'AdminController@editisoclauses');
Route::post('/admin/updateisoclauses', 'AdminController@updateisoclauses');
Route::post('/admin/addstandard', 'AdminController@addstandard');

//category
Route::get('/admin/viewCategories', 'AdminController@viewCategories');
Route::get('/admin/editCategory', 'AdminController@editCategory');
Route::get('/admin/corrective/viewhistory/{fieldname}/{category}','AdminController@viewPNCHistory');
Route::get('/admin/corrective/view-ncr-added-field/{category}','AdminController@viewNcrAddedField');
Route::post('/admin/updateCategory', 'AdminController@updateCategory');
Route::get('/admin/removeCategory', 'AdminController@removeCategory');
Route::post('/admin/add-category', 'AdminController@addCategory')->name('admin.addCategory');
Route::get('/admin/check-category', 'AdminController@checkCategory')->name('admin.checkCategory');
Route::post('/admin/ajaxEnableSource','AdminController@ajaxEnableSource')->name('admin.corrective.ajax_enable_source');
//Corrective Detection Stage
Route::get('/admin/check-add-detection-stage', 'AdminController@checkAddDetectionStage');
Route::post('/admin/add-detection-stage', 'AdminController@addDetectionStage');
Route::get('/admin/remove-detection-stage/{id}', 'AdminController@removeDetectionStage');
Route::post('/admin/update-detection-stage/{id}', 'AdminController@updateDetectionStage');
Route::get('/admin/check-edit-detection-stage', 'AdminController@checkEditDetectionStage');
Route::post('/admin/enable-detection-stage', 'AdminController@enableDetectionStage');
Route::post('/admin/detection-stage/update-label', 'AdminController@updateDetectionStageLabel');

//audit checklist conformance
Route::get('/admin/addconformance', 'AdminController@addconformance')->name('addauditchecklistconformance');
Route::post('/admin/insertconformance', 'AdminController@insertconformance')->name('auditinsertconformance');
Route::get('/admin/editconformance/{id}', 'AdminController@editconformance')->name('editauditconformance');
Route::post('/admin/updateconformance/', 'AdminController@updateconformance')->name('updateauditconformance');

//audit root cause and corrective actions
Route::get('/admin/addrootcorrective', 'AdminController@addrootcorrective')->name('addauditaddrootcorrective');
Route::post('/admin/insertrootcorrective', 'AdminController@insertrootcorrective')->name('auditinsertrootcorrective');
Route::get('/admin/editrootcorrective/{id}', 'AdminController@editrootcorrective')->name('editauditrootcorrective');
Route::post('/admin/updaterootcorrective/', 'AdminController@updaterootcorrective')->name('updateauditrootcorrective');
Route::get('/admin/deleterootcorrective/{id}', 'AdminController@deleterootcorrective')->name('deleteauditrootcorrective');

//hse
Route::get('/admin/viewhseTypes', 'AdminController@viewhseTypes');
Route::get('/admin/edithseType', 'AdminController@edithseType');
Route::post('/admin/addhseType', 'AdminController@addhseType');
Route::post('/admin/updatehseType', 'AdminController@updatehseType');

Route::get('/admin/removehseType', 'AdminController@removehseType');
//category

Route::get('/admin/viewhseCategories', 'AdminController@viewhseCategories');
Route::get('/admin/edithseCategory', 'AdminController@edithseCategory');
Route::post('/admin/updatehseCategory', 'AdminController@updatehseCategory');
Route::get('/admin/removehseCategory', 'AdminController@removehseCategory');
Route::post('/admin/addhseCategory', 'AdminController@addhseCategory');

//for risk
Route::get('/admin/riskinfo', 'AdminController@riskinfo');
Route::post('/admin/addriskinfo', 'AdminController@addriskinfo');
Route::get('/admin/removeriskinfo', 'AdminController@removeriskinfo');
//for ohs
Route::get('/admin/ohsinfo', 'AdminController@ohsinfo');
Route::post('/admin/addohsinfo', 'AdminController@addohsinfo');
Route::get('/admin/removeohsinfo', 'AdminController@removeohsinfo');
//for env
Route::get('/admin/enviinfo', 'AdminController@enviinfo');
Route::post('/admin/addenvinfo', 'AdminController@addenvinfo');
Route::get('/admin/removeenvinfo', 'AdminController@removeenvinfo');
Route::get('/admin/nearmiss/qr','AdminController@nearMissQr')->name('nearmiss.qr');
Route::get('admin/nearmiss-qr/download/pdf', 'AdminController@downloadPDF')
    ->name('admin.qr.download.pdf');
//for enviaspect probabilities
Route::get('/admin/remove-env-probabilities/{id}', 'AdminController@removeEnvProbabilities')->name('probabilites.remove');
Route::post('/admin/edit-env-probabilities', 'AdminController@editEnvProbabilities')->name('probabilites.edit');

//for enviaspect consequences
Route::get('/admin/remove-env-consequences/{id}', 'AdminController@removeEnvConsequences')->name('consequences.remove');

//for enviaspect regulatory requirements
Route::get('/admin/remove-env-regulatory-requirements/{id}', 'AdminController@removeEnvRegulatory')->name('regulatory.remove');

//for enviaspect quantities
Route::get('/admin/remove-env-quantity/{id}', 'AdminController@removeEnvQunatity')->name('quantity.remove');

//for enviaspect control measures
Route::get('/admin/remove-env-control-measures/{id}', 'AdminController@removeEnvControlMeasures')->name('control_measures.remove');

//for add category in enviaspect
Route::post('/admin/addCategory', 'AdminController@addEnvCategory')->name('admin.enviaspect.add_category');

//for HR mgmt
Route::get('/admin/addjobcode', 'AdminController@addjobcode');
Route::post('/admin/submitjobcode', 'AdminController@submitjobcode');
//near miss types
Route::get('/admin/viewnearmissTypes', 'AdminController@viewnearmissTypes');
Route::post('/admin/addnearmissType', 'AdminController@addnearmissType');
Route::get('/admin/editnearmissType', 'AdminController@editnearmissType');
Route::post('/admin/updatenearmissType', 'AdminController@updatenearmissType');
Route::get('/admin/removenearmissType', 'AdminController@removenearmissType');
//nearmiss target info
Route::post('/admin/addnearmisstarget', 'AdminController@addnearmisstarget');
Route::get('/admin/editnearmisstarget', 'AdminController@editnearmisstarget');
Route::post('/admin/updatenearmisstarget', 'AdminController@updatenearmisstarget');
Route::get('/admin/removenearmisstarget', 'AdminController@removenearmisstarget');

//opportunity types
Route::get('/admin/viewopportunitytypes', 'AdminController@viewopportunitytypes');
Route::post('/admin/opportunity/addtypes', 'AdminController@addopportunitytypes');
Route::get('/admin/opportunity/edittype/{id}', 'AdminController@editopportunitytypes');
Route::post('/admin/opportunity/updateopportunitytype', 'AdminController@updateopportunitytype');
Route::get('/admin/opportunity/deletetype/{id}', 'AdminController@deleteopportunitytype');

//objective types
Route::get('/admin/viewobjectivetypes', 'AdminController@viewobjectivetypes');
Route::post('/admin/objective/addtypes', 'AdminController@addobjectivetypes');
Route::get('/admin/objective/edittype/{id}', 'AdminController@editobjectivetypes');
Route::post('/admin/objective/updateobjectivetype', 'AdminController@updateobjectivetype');
Route::get('/admin/objective/deletetype/{id}', 'AdminController@deleteobjectivetype');

//for the plants
Route::get('/admin/viewPlants', 'AdminController@viewPlants');
Route::post('/admin/addPlant','AdminController@addPlant');
Route::post('/admin/updatePlant','AdminController@updatePlant');
Route::post('/admin/deletePlant','AdminController@deletePlant');
//CONTEXT MODULE RELATED
Route::get('/admin/viewPurpose', 'AdminController@viewPurpose');
Route::get('/admin/change-log/settings', 'AdminController@changeLogSettings')->name('admin.change-log.settings');
Route::post('/admin/addPurpose', 'AdminController@addPurpose');
Route::get('/admin/editPurpose', 'AdminController@editPurpose');
Route::post('/admin/updatePurpose', 'AdminController@updatePurpose');
Route::get('/admin/removePurpose', 'AdminController@removePurpose');
Route::post('/admin/searchedPurpose', 'AdminController@searchedPurpose');

Route::get('/admin/removeContextSeverity/{id}', 'AdminController@removeContextSeverity')->name('admin.removeContextSeverity');
Route::post('/admin/addSeverity', 'AdminController@addSeverity')->name('admin.addSeverity');
Route::get('/admin/editSeverity/{id}', 'AdminController@editSeverity')->name('admin.editSeverity');
Route::post('/admin/updateSeverity', 'AdminController@updateSeverity')->name('admin.updateSeverity');

Route::post('/admin/addRequestReviewer', 'AdminController@addRequestReviewer');
Route::get('/admin/editRequestReviewer', 'AdminController@editRequestReviewer');
Route::post('/admin/updateRequestReviewer', 'AdminController@updateRequestReviewer');
Route::get('/admin/removeRequestReviewer', 'AdminController@removeRequestReviewer');

Route::get('/admin/viewPriority', 'AdminController@viewPriority');
Route::post('/admin/addRequestApprover', 'AdminController@addRequestApprover');
Route::get('/admin/editRequestApprover', 'AdminController@editRequestApprover');
Route::post('/admin/updateRequestApprover', 'AdminController@updateRequestApprover');
Route::get('/admin/removeRequestApprover', 'AdminController@removeRequestApprover');

Route::get('/admin/changeCategories', 'AdminController@viewchangecategory');
Route::post('/admin/addcat', 'AdminController@addCat');
Route::get('/admin/editcat', 'AdminController@editCat');
Route::post('/admin/updatecat', 'AdminController@updateCat');
Route::get('/admin/removecat', 'AdminController@removeCat');
Route::post('/admin/searchedcat', 'AdminController@searchedCat');

//admin product/service
Route::get('/admin/viewproduct', 'AdminController@viewproduct');
Route::post('/admin/product/excel-upload', 'AdminController@productExcelUpload')->name('admin.product.excel_upload');
Route::get('/admin/editproduct', 'AdminController@editproduct');
Route::post('/admin/updateproduct', 'AdminController@updateproduct');
Route::get('/admin/removeproduct', 'AdminController@removeproduct');
Route::get('/admin/searchedproduct', 'AdminController@searchedproduct');
Route::post('/admin/searchedproduct', 'AdminController@searchedproduct');
Route::post('/admin/addproduct', 'AdminController@addproduct');

//admin customize report
Route::get('/admin/dynamic/audit/reports', 'AdminController@auditdynamicreports')->name('admin.audit.dynamicreports');
Route::post('/admin/audit/uploadreport', 'AdminController@uploadauditreport')->name('admin.audit.uploadreport');

//admin client logo upload - profile
Route::get('/admin/viewclientprofile', 'AdminController@clientviewprofile')->name('admin.client.profile');
Route::post('/admin/uploadclientprofile', 'AdminController@uploadclientlogo')->name('admin.client.uploadlogo');
Route::get('/admin/security/MFA', 'Admin\Security\MFAController@index')->name('admin.security.mfa');
Route::post('/admin/security/enable-disable-MFA', 'Admin\Security\MFAController@enableDisableMFA')->name('admin.security.enableDisableMFA');
//admin routes for incident reports
Route::get('/admin/addupdate/incidentelements', 'AdminController@add_update_IncidentElements');
Route::post('/admin/addIncidentType', 'AdminController@addIncidentType');
Route::post('/admin/updatedelete/incidenttype', 'AdminController@updatedeleteIncidentType');

Route::post('/admin/addIncidentPrevention', 'AdminController@addIncidentPrevention');
Route::post('/admin/updatedelete/incidentprevention', 'AdminController@updatedeleteIncidentPrevention');

Route::post('/admin/addIncidentProtection', 'AdminController@addIncidentProtection');
Route::post('/admin/updatedelete/incidentprotection', 'AdminController@updatedeleteIncidentProtection');

//waste routes for admin
Route::get('/admin/wastedesc', 'AdminController@wastedesc')->name('admin.waste.wastedesc');
Route::post('/admin/addwasteType', 'AdminController@addwasteType')->name('admin.waste.addwastetype');
Route::get('/admin/editwaste/{id}', 'AdminController@editwaste');
Route::post('/admin/updatewaste', 'AdminController@updatewaste');
Route::get('/admin/removewasteType/{id}', 'AdminController@removewasteType');
Route::get('/admin/editwasteType/{id}', 'AdminController@editwasteType');
Route::post('/admin/updatewasteType', 'AdminController@updatewasteType');
Route::post('/admin/ajaxwastetarget', 'AdminController@ajaxWasteTarget')->name('admin.waste.ajaxwastetarget');
Route::get('/admin/removewasteTarget/{id}', 'AdminController@removewasteTarget')->name('admin.waste.removewasteTarget');
Route::get('/admin/editwasteTarget/{id}', 'AdminController@editwasteTarget')->name('admin.waste.editwastetarget');
Route::post('/admin/updatewasteTarget', 'AdminController@updatewasteTarget')->name('admin.waste.updatewastetarget');
Route::get('/admin/wastetypes', 'AdminController@showWasteTypes')->name('admin.waste.showWasteType');
Route::get('/admin/wastetargets', 'AdminController@showWasteTarget')->name('admin.waste.showWasteTarget');
Route::get('/admin/wasteunits', 'AdminController@showWasteUnit')->name('admin.waste.showWasteUnit');
Route::get('/admin/wastedisposalmethods', 'AdminController@showWasteDisposalMethod')->name('admin.waste.showWasteDisposalMethod');
Route::get('/admin/editwasteUnit/{id}', 'AdminController@editwasteUnit');
Route::post('/admin/updatewasteUnit', 'AdminController@updatewasteUnit');
Route::get('/admin/removewasteUnit/{id}', 'AdminController@removewasteUnit');
Route::post('/admin/addwasteUnit', 'AdminController@addwasteUnit')->name('admin.waste.addwasteunit');

Route::get('/admin/editwasteDisposalMethod/{id}', 'AdminController@editwasteDisposalMethod');
Route::post('/admin/updatewasteDisposalMethod', 'AdminController@updatewasteDisposalMethod');
Route::get('/admin/removewasteDisposalMethod/{id}', 'AdminController@removewasteDisposalMethod');
Route::post('/admin/addwasteDisposalMethod', 'AdminController@addwasteDisposalMethod')->name('admin.waste.addwastedisposalmethod');

//vendor routes for admin
Route::get('/admin/vendorEvaluationDetails', 'AdminController@vendorEval');
Route::get('/admin/vendor/import-template', 'AdminController@vendorImportTemplate')->name('admin.vendor.import-template');
Route::get('/user/vendor/import/template', 'AdminController@vendorImportTemplate')->name('vendor.register-import.template');
Route::post('/admin/vendor/excel-upload', 'AdminController@vendorExcelUpload')->name('admin.vendor.excel_upload');
Route::post('/admin/vendor/import-preview', 'AdminController@vendorImportPreview')->name('admin.vendor.import-preview');
Route::get('/user/vendor/import', 'AdminController@vendorRegisterImport')->name('vendor.register-import');
Route::post('/user/vendor/import/preview', 'AdminController@vendorImportPreview')->name('vendor.register-import.preview');
Route::post('/user/vendor/import', 'AdminController@vendorExcelUpload')->name('vendor.register-import.save');
Route::get('/admin/vendorEvaluationResult', 'AdminController@vendorResult');
Route::get('/admin/editres', 'AdminController@editres');
Route::post('/admin/updateres', 'AdminController@updateRes');

Route::get('/admin/AddQstns', 'AdminController@addqstns');
Route::post('/admin/insertqstns', 'AdminController@insertqstns');
Route::get('/admin/editQstns', 'AdminController@editQstns');
Route::post('/admin/updateqstns', 'AdminController@updateQstns');
Route::get('/admin/CarryQstnID', 'AdminController@CarryQstnID');

Route::get('/admin/removeQstn', 'AdminController@removeQstn');
//audit root cause and corrective actions
Route::get('/admin/addcorrectiverootcorrective', 'AdminController@addcorrectiverootcorrective')->name('add_corrective_add_root_corrective');
Route::post('/admin/insertcorrectiverootcorrective', 'AdminController@insertcorrectiverootcorrective')->name('corrective_insert_root_corrective');
Route::get('/admin/editcorrectiverootcorrective/{id}', 'AdminController@editcorrectiverootcorrective')->name('edit_corrective_root_corrective');
Route::post('/admin/updatecorrectiverootcorrective/', 'AdminController@updatecorrectiverootcorrective')->name('update_corrective_root_corrective');
Route::get('/admin/deletecorrectiverootcorrective/{id}', 'AdminController@deletecorrectiverootcorrective')->name('delete_corrective_root_corrective');
//forgot password routes
Route::post('/verify/email', config('tenancy.enabled') ? 'Saas\TenantPasswordController@requestCode' : 'Auth\ForgotPasswordController@verifyEmails')->name('verifyemail')->middleware(config('tenancy.enabled') ? 'throttle:3,1' : []);
Route::post('/reset/password', config('tenancy.enabled') ? 'Saas\TenantPasswordController@verifyCode' : 'Auth\ResetPasswordController@verifyVerificationcode')->name('resetpassword')->middleware(config('tenancy.enabled') ? 'throttle:5,1' : []);
Route::post('/reset/password/confirm', config('tenancy.enabled') ? 'Saas\TenantPasswordController@resetPassword' : 'Auth\ResetPasswordController@confirmResetPassword')->name('confirmreset')->middleware(config('tenancy.enabled') ? 'throttle:5,1' : []);

//for converting to pdf
Route::post('/user/convert/file/{tvalue}', 'UserController@convertpdf');
Route::post('/user/exports/spreadsheet', 'BrandedExportController@spreadsheet')->name('exports.spreadsheet');
//admin routes
//employees details
//Route::get('/admin/employeedetails', 'AdminController@employeedetails');
Route::get('/admin/employeelist', 'AdminController@employeedetails');
Route::get('/admin/addemployees', 'AdminController@addemployeedetails');
Route::post('/admin/upload/empdetails', 'AdminController@add_to_database');
//Route::post('/admin/addmore/employeedetails', 'AdminController@add_more_empdetails');
Route::post('/admin/addmore/employeedetails', 'AdminController@more_empdetails');
Route::get('/admin/displayeditEmp/{id}/edit', 'AdminController@displayeditEmp');
Route::post('/admin/updateEmp/{id}', 'AdminController@updateEmp');
Route::get('/admin/deleteemployee', 'AdminController@deleteemployeeID');
Route::get('/admin/removeEmp', 'AdminController@removeEmp');
Route::post('/admin/multipleempaction', 'AdminController@multipleaction');
Route::post('/admin/multipleempupdate', 'AdminController@updateallEmp');

//calibration master list
//Route::get('/admin/calibrationlist', 'AdminController@calibrationdetails');
Route::get('/admin/calibrationlist', 'AdminController@calibrationindex');
Route::get('/admin/addcalibration', 'AdminController@addcalibrationlist');
Route::post('/admin/upload/caldetails', 'AdminController@insertcal');
Route::post('/admin/multiplecalaction', 'AdminController@multiplecalaction');
Route::post('/admin/calinstupdate', 'AdminController@updateallcal')->name('updatecalmastinst');

//document master list
Route::get('/admin/documentmasterlist', 'AdminController@documentindex');
Route::get('/admin/adddocumentmaster', 'AdminController@adddocumentmaster');
Route::post('/admin/upload/docmasterdetails', 'AdminController@insertdocmaster');
Route::post('/admin/multipledocmasteraction', 'AdminController@multipledocmasteraction');

//Occupational Health
//Category
Route::get('/admin/health/category', 'AdminController@healthcategorylist');
Route::post('/admin/health/addcategory', 'AdminController@addhealthcategory');
Route::get('/admin/health/editcategory/{id}', 'AdminController@edithealthcategory');
Route::post('/admin/health/updatehealthcategory', 'AdminController@updatehealthcategory');
Route::get('/admin/health/deletecategory/{id}', 'AdminController@deletehealthcategory');
//Treatments
Route::get('/admin/health/treatment', 'AdminController@healthtreatment');
Route::post('/admin/health/addtreatment', 'AdminController@addtreatment');
Route::get('/admin/health/edittreatment/{id}', 'AdminController@edittreatment');
Route::post('/admin/health/updatetreatment', 'AdminController@updatetreatment');
Route::get('/admin/health/deletetreatment/{id}', 'AdminController@deletetreatment');
//Injury Work Related Case type
Route::get('/admin/health/injury', 'AdminController@viewinjury');
Route::post('/admin/health/addinjurywork', 'AdminController@addinjurywork');
Route::get('/admin/health/editinjurywork/{id}', 'AdminController@editinjurywork');
Route::post('/admin/health/updateinjurywork', 'AdminController@updateinjurywork');
Route::get('/admin/health/deleteinjurywork/{id}', 'AdminController@deleteinjurywork');
//Illness Non-Work Related Case type
Route::get('/admin/health/illness', 'AdminController@viewillness');
Route::post('/admin/health/addillnessnonwork', 'AdminController@addillnessnonwork');
Route::get('/admin/health/editillnonwork/{id}', 'AdminController@editillnonwork');
Route::post('/admin/health/updateillnessnonwork', 'AdminController@updateillnessnonwork');
Route::get('/admin/health/deleteillnonwork/{id}', 'AdminController@deleteillnonwork');
//Nature of Injury
Route::get('/admin/health/injurynature', 'AdminController@viewinjurynature');
Route::post('/admin/health/addinjurynature', 'AdminController@addinjurynature');
Route::get('/admin/health/editinjurynature/{id}', 'AdminController@editinjurynature');
Route::post('/admin/health/updateinjurynature', 'AdminController@updateinjurynature');
Route::get('/admin/health/deleteinjurynature/{id}', 'AdminController@deleteinjurynature');
//Nature of Illness
Route::get('/admin/health/illnessnature', 'AdminController@viewillnessnature');
Route::post('/admin/health/addillnessnature', 'AdminController@addillnessnature');
Route::get('/admin/health/editillnessnature/{id}', 'AdminController@editillnessnature');
Route::post('/admin/health/updateillnessnature', 'AdminController@updateillnessnature');
Route::get('/admin/health/deleteillnessnature/{id}', 'AdminController@deleteillnessnature');

/**---Admin routes for Management review ---*/
//Agenda type
Route::get('/admin/management/agendatypes', 'AdminController@managementagendatypes')->name('management.agendatypes');
Route::post('/admin/management/addagendatypes', 'AdminController@addagendatypes');
Route::get('/admin/management/editagendatypes/{id}', 'AdminController@editagendatypes');
Route::post('/admin/management/updateagendatype', 'AdminController@updateagendatype');

//Agenda
Route::get('/admin/management/agenda', 'AdminController@managementagenda')->name('management.agenda');
Route::get('/admin/management/addagenda', 'AdminController@addagenda')->name('management.addagenda');
Route::post('/admin/management/insertagenda', 'AdminController@insertagenda');
Route::get('/admin/management/editagenda/{id}', 'AdminController@editagenda');
Route::post('/admin/management/updateagenda', 'AdminController@updateagenda');
Route::post('/admin/management/addagendaajax', 'AdminController@addagendaajax')->name('management.addagendaajax');
Route::get('/admin/management/agendapointdelete/{id}', 'AdminController@agendapointdelete')->name('management.agendapointdelete');

//Location
Route::get('/admin/management/location', 'AdminController@managementlocation')->name('management.location');
Route::post('/admin/management/addlocation', 'AdminController@addmanagementlocation');
Route::get('/admin/management/editlocation/{id}', 'AdminController@editmanagementlocation');
Route::post('/admin/management/updatelocation', 'AdminController@updatemanagementlocation');
Route::get('/admin/management/deletelocation/{id}', 'AdminController@deletemanagementlocation');

/**---Email Notification ---*/
Route::get('/admin/emailnotificationlist', 'AdminController@emailnotificationlist')->name('admin.emailnotificationlist');
Route::post('/admin/emailnotification/addemailnotificationajax', 'AdminController@addemailnotificationajax')->name('admin.addemailnotificationajax');
Route::post('/admin/emailnotification/selectemaildetails', 'AdminController@selectemaildetails')->name('admin.selectemaildetails');
Route::get('/admin/emailnotification/deleteemailusers', 'AdminController@deleteemailusers')->name('admin.deleteemailusers');
// Route::get('/admin/emailnotification/add', 'AdminController@addemailnotification')->name('admin.addemailnotification');
// Route::post('/admin/emailnotification/insert', 'AdminController@insertemailnotification')->name('admin.insertemailnotification');
Route::get('/admin/emailnotification/edit/{id}', 'AdminController@editemailnotification')->name('admin.editemailnotification');
Route::post('/admin/emailnotification/update', 'AdminController@updateemailnotification')->name('admin.updateemailnotification');
Route::get('/admin/emailnotification/blocked/{id}', 'AdminController@blockemailnotification')->name('admin.blockemailnotification');
Route::get('/admin/emailnotification/unblock/{id}', 'AdminController@unblockemailnotification')->name('admin.unblockemailnotification');

//Admin System Management
Route::group(['prefix' => '/admin/system-management', 'as' => 'admin.systemManagement'], function() {
    Route::get('backup', 'Admin\SystemManagement\BackupController@index')->name('.backup');
    Route::post('database-backup', 'Admin\SystemManagement\BackupController@databaseBackup')->name('.databaseBackup');
    Route::post('files-backup', 'Admin\SystemManagement\BackupController@filesBackup')->name('.filesBackup');
    Route::get('backup/download/{id}', 'Admin\SystemManagement\BackupController@download')->name('.backup.download');
    Route::post('backup/delete', 'Admin\SystemManagement\BackupController@delete')->name('.backup.delete');
});

//Customer satisfaction module (admin panel)
Route::group(['prefix' => '/admin/customer-satisfaction', 'as' => 'admin.customer.'], function () {
    Route::get('evaluationDetails', 'AdminController@customerEvaluationDetails')->name('evaluationDetails');
    Route::delete('deleteQstn/{id}', 'AdminController@deleteCustomerQstn')->name('deleteQstn');
    Route::get('editQstn/{id}', 'AdminController@editCustomerQstn')->name('editQstn');
    Route::post('updateQstn', 'AdminController@updateCustomerQstn')->name('updateQstn');
    Route::get('addQstn/{type}', 'AdminController@addCustomerQstn')->name('addQstn');
    Route::post('insertQstn', 'AdminController@insertCustomerQstn')->name('insertQstn');
});
//ajax for show profile pictures
Route::get('/show/{id}/{modelname}', 'BaseController@getProfilePic')->name('profileImage');
Route::get('/upload-file', 'BaseController@showFileUpload')->name('showFileUpload')->middleware('auth:admin');
Route::post('/upload-file', 'BaseController@fileUpload')->name('fileUpload');

Route::group(['prefix' => '/admin/complaint', 'as' => 'admin.complaint.'], function () {
    Route::get('/category', 'AdminController@indexComplaint')->name('category');
    Route::post('/addcategory','AdminController@addComplaintCategory');
    Route::post('/editcategory','AdminController@editComplaintCategory');
    Route::post('/deletecategory','AdminController@deleteComplaintCategory');
    Route::post('/addcategoryexcel','AdminController@addCategoryExcel');
    Route::post('/addcomplaintunit','AdminController@addComplaintUnit')->name('addcomplaintunit');
    Route::get('/unit', 'AdminController@complaintUnit')->name('unit');
    Route::post('/deleteunit','AdminController@deleteComplaintUnit')->name('deleteunit');
    Route::post('/editunit','AdminController@editComplaintUnit')->name('editunit');
    Route::post('/update-complaint-category-plant-dependency','AdminController@updateComplaintCategoryPlantDependency')->name('updateComplaintCategoryPlantDependency');
    Route::post('/update-complaint-category-plant-mapping','AdminController@updateComplaintCategoryPlantMapping')->name('updateComplaintCategoryPlantMapping');

    Route::get('/complaint-form-configuration', 'Admin\Complaint\ComplaintFormConfigurationController@index')->name('complaintFormConfiguration');
    Route::post('/complaint-form-configuration', 'Admin\Complaint\ComplaintFormConfigurationController@store')->name('saveComplaintFormConfiguration');

    Route::resource('/source-of-issue', 'Admin\Complaint\SourceOfIssueController');
});

Route::group(['prefix' => '/admin/custom_field', 'as' => 'admin.custom_field.'], function () {
    Route::get('/custom-field-configuration', [CustomFieldController::class, 'index'])->name('custom_field_configuration');
    Route::get('/get-target-display-page', [CustomFieldController::class, 'getTargetDisplayPage'])->name('get_target_display_page');
    Route::post('/validate-field-name', [CustomFieldController::class, 'validateFieldName'])->name('validate_field_name');
    Route::post('/custom-fields', [CustomFieldController::class, 'store']);
    Route::get('/custom-fields-edit/{id}', [CustomFieldController::class, 'edit']);
    Route::post('/custom-fields/update', [CustomFieldController::class, 'update']);
    Route::delete('/custom-fields/{id}', [CustomFieldController::class, 'destroy']);
    Route::get('/custom-fields-preview',[CustomFieldController::class,'preview']);
});
Route::group(['prefix' => '/admin/compliance', 'as' => 'admin.compliance.'], function () {
    Route::get('/index', 'AdminController@indexCompliance')->name('index');
    //Regulatory
    Route::post('/addregulatory','AdminController@addComplianceRegulatory');
    Route::post('/editregulatory','AdminController@editComplianceRegulatory');
    Route::delete('/deleteregulatory/{id}','AdminController@deleteComplianceRegulatory');
    Route::post('/checkuniquerequlatory','AdminController@checkUniqueRegulatory');
    Route::get('/viewregulatory/{id}','AdminController@viewComplianceDetails');
    Route::get('/edit-regulatory-modal/{id}','AdminController@getEditRegulatoryModal');
    //Legal Document
    Route::post('/addlegaldocument','AdminController@addLegalDocument');
    Route::delete('/deletelegaldocument/{id}','AdminController@deleteLegalDocument');
    Route::post('/editlegaldocument','AdminController@editLegalDocument');
    Route::post('/checkuniquelegaldocument','AdminController@checkUniqueLegalDocument');
    Route::get('/edit-legal-document-modal/{id}','AdminController@getEditLegalDocumentModal');
    Route::post('/review-doc','AdminController@reviewLegalDocument');
    Route::post('/review-auth','AdminController@reviewRegulatory');
    Route::post('/review-doc-multiple','AdminController@reviewLegalDocumentMultiple');
    Route::post('/review-auth-multiple','AdminController@reviewRegulatoryMultiple');

});
Route::get('/compliance/review-regulatory/{id}/{action}/{token}/{admin_id}','ApprovalController@reviewRegulatory')->name('regulatoryapproval.process');
Route::get('/compliance/review-legal-document/{id}/{action}/{token}/{admin_id}','ApprovalController@reviewLegalDocument')->name('legaldocument.approval.process');
Route::get('/public/nearmiss/report','ApprovalController@nearMissAdd')->name('nearmiss.add');
Route::post('/public/nearmiss/report/submit','ApprovalController@nearMissAddSubmit')->name('nearmiss.submit');
Route::post('/public/nearmiss/report/employeeid-verification','ApprovalController@nearMissEmployeeidVerification')->name('nearmiss.employee.verify');
// Route::any('/ckfinder/connector', '\CKSource\CKFinderBridge\Controller\CKFinderController@requestAction')
//     ->name('ckfinder_connector');

// Route::any('/ckfinder/browser', '\CKSource\CKFinderBridge\Controller\CKFinderController@browserAction')
//     ->name('ckfinder_browser');
// Route::group(['middleware' => ['CustomCKFinderAuth']], function () {
//     Route::any('/ckfinder/connector', 'CKSource\CKFinderBridge\Controller\CKFinderController@requestAction')->name('ckfinder_connector');
//     Route::any('/ckfinder/browser', 'CKSource\CKFinderBridge\Controller\CKFinderController@browserAction')->name('ckfinder_browser');
// });
//-------------------------------------------------------Admin And USER Related Routes List END -----------------------------------------------------------------//

/**\
-------------------------------------------------Please write the admin panel related routes above this section.-------------------------------------------------*
 */
/**
 * Module Routes Lists Start --------------------- USER PANEL - Modules------------------------------------------------------------------------------------
 *
 */
Route::middleware(['track.activity','module.workflow'])->group(function () {
    Route::get('/user/audit-management/findings/{id}/examples','AuditNcrAssistantController@examples')->name('audit.ncr.examples');
    Route::post('/user/audit-management/findings/{id}/suggest','AuditNcrAssistantController@suggest')->middleware('throttle:10,1')->name('audit.ncr.suggest');
    Route::post('/user/audit-management/findings/{id}/files','AuditCatalogController@findingFiles')->name('audit.finding.files');
    Route::get('/user/audit-management/findings/export','AuditCatalogController@findingsExport')->name('audit.findings.export');
    Route::get('/user/audit-management/checklists/{id}/import','AuditCatalogController@checkpointImport')->name('audit.checkpoint.import');
    Route::post('/user/audit-management/checklists/{id}/import/preview','AuditCatalogController@checkpointPreview')->middleware('throttle:10,1')->name('audit.checkpoint.preview');
    Route::get('/user/audit-management/checklists/{id}/import/review/{token}','AuditCatalogController@checkpointImportReview')->where('token','[a-fA-F0-9-]{36}')->name('audit.checkpoint.review');
    Route::post('/user/audit-management/checklists/{id}/import/apply','AuditCatalogController@checkpointImportApply')->name('audit.checkpoint.apply');
    Route::get('/user/audit-management/checklists/create','AuditCatalogController@checklistCreate')->name('audit.checklist.create');
    Route::post('/user/audit-management/checklists','AuditCatalogController@checklistStore')->name('audit.checklist.store');
    Route::get('/user/audit-management/checklists/{id}/{operation}','AuditCatalogController@checklistAction')->where('operation','approve|rename|add_section|remove|cancel_removal')->name('audit.checklist.action');
    Route::post('/user/audit-management/checklists/{id}/{operation}','AuditCatalogController@checklistApply')->where('operation','approve|rename|add_section|remove|cancel_removal');
    Route::get('/user/audit-management','AuditModuleController@index')->name('audit.workspace');
    Route::get('/user/audit-management/my-audits','AuditExecutionController@mine')->name('audit.mine');
    Route::post('/user/audit-management/{id}/begin','AuditExecutionController@begin')->where('id','[0-9]+')->name('audit.begin');
    Route::post('/user/audit-management/checklist-records/{id}/answers','AuditExecutionController@save')->where('id','[0-9]+')->name('audit.worksheet.save');
    Route::get('/user/audit-management/{id}/work','AuditExecutionController@work')->where('id','[0-9]+')->name('audit.work');
    Route::get('/user/audit-management/export','AuditModuleController@export')->name('audit.export');
    Route::get('/user/audit-management/program','AuditProgramController@create')->name('audit.program.create');
    Route::post('/user/audit-management/program','AuditProgramController@preview')->name('audit.program.preview');
    Route::post('/user/audit-management/program/schedules','AuditProgramController@store')->name('audit.program.store');
    Route::get('/user/audit-management/schedule','AuditModuleController@create')->name('audit.schedule.create');
    Route::post('/user/audit-management/schedules','AuditModuleController@store')->name('audit.schedule.store');
    Route::get('/user/audit-management/overview','AuditModuleController@analysis')->name('audit.analysis');
    Route::get('/user/audit-management/overview/rating','AuditModuleController@overviewRating')->name('audit.analysis.rating');
    Route::get('/user/audit-management/analysis','AuditModuleController@redirectAnalysis');
    Route::post('/user/audit-management/focus/suggest','AuditFocusController@suggest')->name('audit.focus.suggest');
    Route::post('/user/audit-management/assist','AuditModuleController@assist')->name('audit.assist');
    Route::get('/user/audit-management/schedules/{id}','AuditModuleController@show')->name('audit.record');
    Route::get('/user/audit-management/schedules/{id}/edit','AuditModuleController@edit')->name('audit.schedule.edit');
    Route::post('/user/audit-management/schedules/{id}','AuditModuleController@update')->name('audit.schedule.update');
    Route::get('/user/audit-management/schedules/{id}/pdf','AuditDocumentController@schedulePdf')->name('audit.schedule.pdf');

    Route::prefix('user/energy-performance')->name('energy.')->group(function(){
        Route::get('/', 'EnergyController@index')->name('index');
        Route::get('/create', 'EnergyController@create')->name('create');
        Route::post('/draft', 'EnergyController@draftEnpi')->middleware('throttle:12,1')->name('draft.enpi');
        Route::post('/{id}/baselines/draft', 'EnergyController@draftBaseline')->where('id','[0-9]+')->middleware('throttle:12,1')->name('draft.baseline');
        Route::post('/', 'EnergyController@store')->name('store');
        Route::get('/analysis', 'EnergyController@analysis')->name('analysis');
        Route::get('/export', 'EnergyController@export')->name('export');
        Route::get('/integrations', 'EnergyController@integrations')->name('integrations');
        Route::get('/{id}', 'EnergyController@show')->where('id','[0-9]+')->name('show');
        Route::get('/{id}/edit', 'EnergyController@editEnpi')->where('id','[0-9]+')->name('edit');
        Route::post('/{id}', 'EnergyController@update')->where('id','[0-9]+')->name('update');
        Route::post('/{id}/archive', 'EnergyController@archive')->where('id','[0-9]+')->name('archive');
        Route::post('/{id}/baselines', 'EnergyController@baseline')->where('id','[0-9]+')->name('baseline');
        Route::post('/{id}/baselines/{baseline}/decision', 'EnergyController@baselineDecision')->where(['id'=>'[0-9]+','baseline'=>'[0-9]+'])->name('baseline.decision');
        Route::post('/{id}/readings', 'EnergyController@reading')->where('id','[0-9]+')->name('reading');
        Route::post('/{id}/readings/{reading}/decision', 'EnergyController@verify')->where(['id'=>'[0-9]+','reading'=>'[0-9]+'])->name('reading.decision');
        Route::post('/{id}/devices', 'EnergyController@devices')->where('id','[0-9]+')->name('devices');
        Route::post('/{id}/devices/{device}/revoke', 'EnergyController@revoke')->where(['id'=>'[0-9]+','device'=>'[0-9]+'])->name('devices.revoke');
    });

    Route::get('/user/mishal','MishalController@index')->name('mishal.index');
    Route::get('/user/mishal/wording', 'MishalController@wording')->name('mishal.wording');
    Route::post('/user/mishal/wording', 'MishalController@suggestWording')->name('mishal.wording.suggest');
    Route::post('/user/mishal/wording/{id}', 'MishalController@decideWording')->where('id', '[0-9]+')->name('mishal.wording.decide');
    Route::get('/user/mishal/context','MishalController@context')->name('mishal.context');
    Route::get('/user/mishal/matches','MishalController@matches')->name('mishal.matches');
    Route::post('/user/mishal/chat','MishalController@chat')->name('mishal.chat');
    Route::post('/user/mishal/actions','MishalActionController@store')->name('mishal.actions');
    Route::get('/user/mishal/actions/{id}','MishalActionController@show');
    Route::patch('/user/mishal/actions/{id}','MishalActionController@update');
    Route::post('/user/mishal/actions/{id}/confirm','MishalActionController@confirm');
    Route::post('/user/mishal/actions/{id}/cancel','MishalActionController@cancel');

    Route::get('/user/registers/{module}/data','ModuleRegisterController@data')->name('module.register.data');
    Route::get('/user/registers/{module}/export','ModuleRegisterController@export')->name('module.register.export');

    Route::prefix('user/risk-controls')->name('risk.controls.')->group(function(){
        Route::get('/', 'RiskControlController@index')->name('index');
        Route::get('/create', 'RiskControlController@create')->name('create');
        Route::post('/', 'RiskControlController@store')->name('store');
        Route::get('/{id}', 'RiskControlController@show')->where('id','[0-9]+')->name('show');
        Route::get('/{id}/edit', 'RiskControlController@edit')->where('id','[0-9]+')->name('edit');
        Route::put('/{id}', 'RiskControlController@update')->where('id','[0-9]+')->name('update');
        Route::post('/{id}/tests', 'RiskControlController@record')->where('id','[0-9]+')->name('record');
        Route::get('/{id}/tests/{testId}', 'RiskControlController@test')->where(['id'=>'[0-9]+','testId'=>'[0-9]+'])->name('test');
        Route::post('/{id}/tests/{testId}/review', 'RiskControlController@review')->where(['id'=>'[0-9]+','testId'=>'[0-9]+'])->name('review');
    });

    Route::prefix('user/risk-indicators')->name('risk.kri.')->group(function(){
        Route::get('/', 'RiskKriController@index')->name('index');
        Route::get('/create', 'RiskKriController@create')->name('create');
        Route::post('/', 'RiskKriController@store')->name('store');
        Route::get('/{id}', 'RiskKriController@show')->where('id','[0-9]+')->name('show');
        Route::get('/{id}/edit', 'RiskKriController@edit')->where('id','[0-9]+')->name('edit');
        Route::put('/{id}', 'RiskKriController@update')->where('id','[0-9]+')->name('update');
        Route::post('/{id}/readings', 'RiskKriController@reading')->where('id','[0-9]+')->name('reading');
    });

    //risk
    Route::get('/user/risks/ai/organization', 'RiskAiOrganizationController@index')->name('risk.ai.organization');
    Route::post('/user/risks/ai/organization/profile', 'RiskAiOrganizationController@saveProfile')->name('risk.ai.organization.profile');
    Route::post('/user/risks/ai/organization/notes', 'RiskAiOrganizationController@addNote')->name('risk.ai.organization.notes');
    Route::post('/user/risks/ai/organization/notes/{id}/withdraw', 'RiskAiOrganizationController@withdrawNote')->name('risk.ai.organization.withdraw');
    Route::post('/user/risks/ai/feedback', 'RiskAiOrganizationController@feedback')->name('risk.ai.feedback');
    Route::post('/user/risks/ai/feedback/{id}/review', 'RiskAiOrganizationController@reviewFeedback')->name('risk.ai.feedback.review');
    Route::post('/user/ohsrisk/support', 'RiskAiController@ohsSupport')->name('ohsrisk.support');
    Route::get('/user/assessments/illustration-sheets/{sheet}', 'AssessmentPhotoController@illustrationSheet')
        ->name('assessment.illustration.sheet');
    Route::get('/user/assessments/{module}/{assessment}/items/{item}/photo', 'AssessmentPhotoController@show')
        ->where(['module' => 'risk|aspect', 'assessment' => '[0-9]+', 'item' => '[0-9]+'])->name('assessment.photo.show');
    Route::post('/user/assessments/{module}/{assessment}/items/{item}/photo', 'AssessmentPhotoController@store')
        ->where(['module' => 'risk|aspect', 'assessment' => '[0-9]+', 'item' => '[0-9]+'])->middleware('throttle:12,1')->name('assessment.photo.store');
    Route::post('/user/assessments/{module}/{assessment}/items/{item}/illustration', 'AssessmentPhotoController@selectIllustration')
        ->where(['module' => 'risk|aspect', 'assessment' => '[0-9]+', 'item' => '[0-9]+'])->name('assessment.illustration.store');
    Route::post('/user/assessments/{module}/{assessment}/items/{item}/followup', 'AssessmentFollowupController@save')
        ->where(['module' => 'ohs|aspects', 'assessment' => '[0-9]+', 'item' => '[0-9]+'])->name('assessment.followup.save');
    Route::post('/user/assessments/aspects/{assessment}/items/{item}/obligation', 'AssessmentFollowupController@saveObligation')
        ->where(['assessment' => '[0-9]+', 'item' => '[0-9]+'])->name('assessment.obligation.save');
    Route::post('/user/assessments/ai/illustration', 'RiskAiController@illustrationSuggestions')->name('assessment.illustration.suggest');
    Route::post('/user/assessments/ai/draft', 'RiskAiController@assessmentDraft')->name('assessment.ai.draft');
    Route::post('/user/risks/ai/draft', 'RiskAiController@draft')->name('risk.ai.draft');
    Route::get('/user/riskmgmt', 'RiskController@regrisk')->name('risk.index');
    Route::get('/user/riskmgmt/my-risks', 'RiskController@regrisk')->name('risk.mine');
    Route::get('/user/riskmgmt/{id}/detail', 'RiskController@regriskDetail')->name('risk.detail');
    Route::get('/user/riskmgmt/{id}/detail_pdf', 'RiskController@regriskDetailPdf')->name('risk.detail.pdf');
    Route::group(['prefix' => '/user/risks', 'as' => 'risk.'], function () {
        Route::get('/{id}/detail', 'RiskController@show')->name('show');
        Route::get('/{id}/create-mitigation', 'RiskController@createMitigation')->name('create.mitigation');
        Route::get('/closedrisks', 'RiskController@closedrisks')->name('closedrisks');
        Route::get('/addrisk', 'RiskController@addrisk')->name('addrisk');
        Route::post('/submit', 'RiskController@insertrisk')->name('submit');
        Route::get('/resubmitrisk', 'RiskController@resubmit')->name('resubmitrisk');
        Route::post('/resubmitrisk', 'RiskController@resubmitrisk')->name('resubmitrisk_post');
        Route::get('/analysis', 'RiskController@analysis')->name('analysis');
        Route::get('/updaterisk', 'RiskController@adds')->name('updaterisk')->middleware('protect.riskInitialReview');
        Route::post('/updaterisk', 'RiskController@updaterisk')->name('updaterisk_post')->middleware('protect.riskInitialReview');
        Route::get('/disapprove', 'RiskController@disapprove')->name('disapprove');
        Route::post('/disapproving', 'RiskController@disapproving')->name('disapprovingg');
        Route::get('/ownrespo', 'RiskController@own')->name('ownrespo');
        Route::post('/ownrespo', 'RiskController@responsive')->name('ownrespo_post');
        Route::get('/hundred', 'RiskController@hundred')->name('hundred');
        Route::get('/five', 'RiskController@five')->name('five');
        Route::get('/two', 'RiskController@two')->name('two');
        Route::get('/zero', 'RiskController@zero')->name('zero');
        Route::get('/riskreview', 'RiskController@upd')->name('riskreview');
        Route::post('/riskreview', 'RiskController@updatereview')->name('riskreview_post');
        Route::get('/closure', 'RiskController@closurereview')->name('closure');
        Route::post('/closure', 'RiskController@closure')->name('closure_post');
        Route::get('/needmoreaction', 'RiskController@needmoreaction')->name('needmoreaction');
        Route::get('/closed', 'RiskController@closed')->name('closed');
        Route::get('/reopenrisk', 'RiskController@reopenrisk')->name('reopenrisk');
        Route::post('/reopenrisk', 'RiskController@reopen')->name('reponrisk_post');
        Route::get('/delete', 'ModuleConfirmationController@risk');
        Route::post('/delete', 'RiskController@delete')->name('deleterisk');
        Route::get('/archived', 'RiskController@archivedRecords')->name('archived');
        Route::post('/archived/{id}/restore', 'RiskController@restoreArchived')->where('id', '[0-9]+')->name('restore-archived');
        Route::get('/editreq', 'RiskController@editreq')->name('editrisk');
        Route::post('/editrequest', 'RiskController@editrequest')->name('editrequest');
        Route::get('useredit/{id}', 'RiskController@useredit')->name('usereditrisk');
        Route::post('usereditsubmit', 'RiskController@usereditsubmit')->name('usereditrisk_post');
        Route::get('/riskhistory', 'RiskController@riskhistory')->name('riskhistory');
        Route::get('/addopportunity/{id}', 'RiskController@addriskopportunity')->name('addriskopportunity');
        Route::post('/opportunitysubmit', 'RiskController@insertriskopportunity')->name('insertriskopportunity');
        Route::get('/changeriskowner/{id}', 'RiskController@changeriskowner')->name('changeriskowner');
        Route::post('/riskownersubmit', 'RiskController@updateriskowner')->name('updateriskowner');
        Route::get('/notification', 'RiskController@notification')->name('notification');
        Route::get('/export-data/{format}', 'RiskController@exportData')->name('exportData');
    });
    Route::post('/user/riskmgmt/displayriskgroupnameajax', 'RiskController@displayriskgroupnameajax')->name('risk.displayriskgroupnameajax');
    Route::post('/user/riskmgmt/displayriskgroupdetailsajax', 'RiskController@displayriskgroupdetailsajax')->name('risk.displayriskgroupdetailsajax');

    // RACM
    Route::group(['prefix' => '/user/riskmgmt/racm', 'as' => 'racm.'], function () {
        Route::get('/', 'RacmController@index')->name('index');
        Route::get('/create', 'RacmController@create')->name('create');
        Route::post('/', 'RacmController@store')->name('store');
        Route::post('/{id}/edit', 'RacmController@edit')->name('edit');
        Route::post('/{id}/update', 'RacmController@update')->name('update');
        Route::delete('/{id}/delete', 'RacmController@destroy')->name('destroy');
        Route::post('/request-add-reviewers-approver','RacmController@addRequestReviewerApprover');
        Route::get('/review/{ids}/{reviewer}','RacmController@reviewRacms');
        Route::get('/approve/{ids}','RacmController@approveRacms');
        Route::post('/review-submit','RacmController@reviewRacmsSubmit')->name('reviewed');
        Route::post('/approve-submit','RacmController@approveRacmsSubmit')->name('approved');
        Route::post('/review-reject-reason','RacmController@reviewRejectReason');
        Route::post('/approve-reject-reason','RacmController@approveRejectReason');
    });

    // Mitigation
    Route::group(['prefix' => '/user/riskmgmt/mitigations', 'as' => 'mitigations.'], function () {
        Route::get('/', 'MitigationController@index')->name('index');
        Route::post('/', 'MitigationController@store')->name('store');
        Route::get('/create', 'MitigationController@create')->name('create');
        Route::get('/{id}', 'MitigationController@edit')->name('edit');
        Route::get('/show/{id}', 'MitigationController@detail')->name('detail');
        Route::get('/export-pdf/{id}', 'MitigationController@detailPdf')->name('detail.pdf');
        Route::put('/{id}', 'MitigationController@update')->name('update');
        Route::delete('/{id}', 'MitigationController@destroy')->name('destroy');
        Route::post('/{id}/change-progress', 'MitigationController@changeProgress')->name('change.progress');
        Route::get('/{id}/closure-review', 'MitigationController@closureReview')->name('closure.review');
        Route::put('/{id}/close', 'MitigationController@closeMitigation')->name('close');
        Route::get('/{id}/reopen', 'MitigationController@reopen')->name('reopen');
    });
    /* - - - -  - - - - - - - - - - - - - - Start Comments For Risk - - - - - - - - - - - - - - - - - - - - -  */
    Route::group(['prefix' => '/user/riskmgmt/comment', 'as' => 'riskcomment.'], function () {
        Route::post('add', 'RiskCommentController@store')->name('store');
        Route::get('delete/{id}', 'RiskCommentController@destroy')->name('destroy');
        Route::get('delete-reply/{id}', 'RiskCommentController@deleteReply')->name('delete_reply');
        Route::post('edit-comment','RiskCommentController@editComment');
    });
    /* - - - -  - - - - - - - - - - - - - - End Comments For Risk - - - - - - - - - - - - - - - - - - - - -  */

    //CALIBRATION MANAGEMENT
    //Master list of instruments(Register)
    Route::get('/user/calibrationmgmt', 'CalibrationController@index')->name('calibration.index');
    Route::get('/user/calibration/statuslist/{status?}', 'CalibrationController@statusviewlist')->name('calibration.viewlist');
    Route::get('/user/calibration/addinstruments', 'CalibrationController@addinstruments')->name('calibration.add.instruments')->middleware('protect.addInstrument');
    Route::get('/user/calibration/import', 'CalibrationController@importForm')->name('calibration.import')->middleware('protect.addInstrument');
    Route::post('/user/calibration/import', 'CalibrationController@importInstruments')->name('calibration.import.store')->middleware('protect.addInstrument');
    Route::post('/user/calibration/storeinstruments', 'CalibrationController@storeinstruments')->name('calibration.instruments.store')->middleware('protect.addInstrument');
    //Route::get('/user/calibration/addinstruments', 'CalibrationController@add');
    //Route::post('/user/calibration/insert', 'CalibrationController@insertInstruments');
    Route::post('/user/calibration/addInternalReport', 'CalibrationController@addInternalReport');
    Route::any('user/calibration/filtr', 'CalibrationController@filtr');
    Route::any('/user/calibration/internal', 'CalibrationController@internal')->name('int');
    Route::post('/user/calibration/internal2', 'CalibrationController@internal2');
    Route::any('/user/calibration/editins', 'CalibrationController@editins');
    Route::any('/user/calibration/checkinstrumentno', 'CalibrationController@checkInstrumentNo')->name('calibration.instruments.checkinstrumentno');
    Route::any('/user/calibration/instupdate', 'CalibrationController@updateins');
    Route::post('/user/calibration/addcalibrationattachments', 'CalibrationController@addcalibrationattachments')->name('addcalibrationattachments');
    Route::get('/user/calibration/deleteexternalfiles/{id}', 'CalibrationController@deleteexternalfiles');
    Route::post('/user/calibration/addexternalattachments', 'CalibrationController@addexternalattachments')->name('calibration.addexternalattachments');

    Route::get('/user/calibration/cal_log', 'CalibrationController@cal_log');
    Route::get('/user/calibration/cal_logext', 'CalibrationController@cal_logext');
    Route::get('/user/calibration/intrep', 'CalibrationController@intrep');

    Route::get('/user/calibration/viewstatus', 'CalibrationController@viewstatus')->name('calibration.view.status');
    Route::post('/user/calibration/updatestatus', 'CalibrationController@updatestatus');
    Route::get('/user/calibration/disprep', 'CalibrationController@disprep');
    Route::get('/user/calibration/a', 'CalibrationController@a');
    Route::get('/user/calibration/update1', 'CalibrationController@update1')->name('updatecal');

    Route::post('/user/calibration/update2', 'CalibrationController@update2');

    Route::post('/user/calibration/addriskinfo', 'CalibrationController@addriskinfo');
    Route::get('report/print-pdf', 'CalibrationController@printPDF');
    Route::get('report/print-pdfext', 'CalibrationController@printPDF_calext');
    Route::get('report/print-pdf1', 'CalibrationController@printInternalrep');
    Route::get('user/calibration/changereq', 'CalibrationController@changereq')->name('change');
    //Route::get('user/calibration/delete', 'CalibrationController@delete')->name('deletecal');
    Route::post('user/calibration/delete', 'CalibrationController@delete')->name('deletecal');
    Route::get('/user/calibration/analysis', 'CalibrationController@analysis');
    Route::post('/user/calibration/change-status', 'CalibrationController@changeStatus')->name('calibration.change.status');
    Route::post('/user/calibration/change-status-obsolete', 'CalibrationController@changeStatusObsolete')->name('calibration.change.status.obsolete');
    Route::get('/user/calibration/under-list', 'CalibrationController@getUnderCalibrationConList')->name('calibration.user.list');
    Route::post('/user/calibration/store-target-id', 'CalibrationController@storeTargetId')->name('calibration.user.store.target.id');
    Route::get('/user/calibration/update-status-form', 'CalibrationController@displayUpdateStatusForm')->name('calibration.user.show.update.status');
    Route::post('/user/calibration/{id}/calculate-duedate', 'CalibrationController@calculateDueDate')->name('calibration.user.calculate.duedate');
    Route::post('/user/calibration/status-update-handling', 'CalibrationController@handleStatusUpdates')->name('calibration.user.update.update.by.duedate');
    Route::post('/user/calibration/send-mail-to-reviewer', 'CalibrationController@sendMailToReviewer')->name('calibration.user.send.mail.to.reviewer');
    Route::get('/user/calibration/{id}/{type}/show', 'CalibrationController@show')->name('calibration.show');
    Route::get('/user/calibration/{id}/{pagename}/add-attachment', 'CalibrationController@addAttachment')->name('calibration.add.attachment');
    //Route::post('user/calibration/autocomplete', 'CalibrationController@autocomplete')->name('autocomplete');
    //Environmental aspects

    //ADD
    Route::get('/user/enviaspects/home', 'EnviaspectsController@index')->name('enviaspectsdashboard');
    Route::get('/user/enviaspects/add', 'EnviaspectsController@addenviaspects')->name('add');
    Route::post('/user/enviaspects/displayimpactdetailajax', 'EnviaspectsController@displayimpactdetailajax')->name('enviaspects.displayimpactdetailajax');
    Route::post('/user/enviaspects/adddcr', 'EnviaspectsController@adddcr')->name('adddcr');
    //edit location and activity
    Route::get('/user/enviaspects/newedit', 'EnviaspectsController@editnew');
    Route::post('/user/enviaspects/editnew', 'EnviaspectsController@newedit');

    Route::get('/user/enviaspects/addaspect', 'EnviaspectsController@addaspect');
    Route::post('/user/enviaspects/adddcrr', 'EnviaspectsController@adddcrr');

    Route::get('/user/enviaspects/folder', 'EnviaspectsController@folder')->name('enviaspect.folder');
    Route::post('/user/enviaspects/createfolder', 'EnviaspectsController@createfolder');
    //mr edit

    Route::post('/user/enviaspects/editrequest_envi', 'EnviaspectsController@editrequest_envi');
    Route::get('/user/enviaspects/editenvi', 'EnviaspectsController@editenvi')->name('editenvi');
    //List
    Route::get('/user/enviaspects/listofaspects/{department}', 'EnviaspectsController@regenviaspects')->name('enviaspects.dep');
    Route::get('/user/enviaspects/assessments/{assessmentId}', 'EnviaspectsController@assessmentRecord')
        ->where('assessmentId', '[1-9][0-9]*')->name('enviaspects.assessment');
    Route::get('/user/enviaspects/all/{type?}', 'EnviaspectsController@allAspects')->name('enviaspects.all');

    Route::get('/user/enviaspects/listofaspects1/{location}', 'EnviaspectsController@regenviaspects1');


    Route::get('/url/enviaspects/listofaspects', 'EnviaspectsController@viewenviaspects');
    Route::any('user/enviaspects/filtr', 'EnviaspectsController@filtr');
    Route::get('/user/enviaspects/review', 'EnviaspectsController@adds');
    Route::post('/user/enviaspects/review', 'EnviaspectsController@updateaspects');

    //Approve Aspect
    Route::get('/user/enviaspects/approve/{id}', 'EnviaspectsController@approve')->name('user.enviaspects.approve');
    Route::post('/user/enviaspects/approve', 'EnviaspectsController@doApprove')->name('user.enviaspects.add_approve');

    Route::get('/user/enviaspects/secondaryreview', 'EnviaspectsController@addsecondary');
    Route::post('/user/enviaspects/secondaryreview', 'EnviaspectsController@updatesecondary');
    Route::get('/user/enviaspects/resubmit', 'EnviaspectsController@resubmit');
    Route::post('/user/enviaspects/resubmit', 'EnviaspectsController@updateresubmit');
    Route::get('/user/enviaspects/propose', 'EnviaspectsController@propose');
    Route::post('user/enviaspects/propose_change', 'EnviaspectsController@propose_change')->name('proposechanges');
    Route::get('/user/enviaspects/action/{id}', 'EnviaspectsController@action')->name('user.enviaspect.action');
    Route::post('/user/enviaspects/control_pro', 'EnviaspectsController@control_pro')->name('user.enviaspect.control_pro');

    //DELETE  Edited: Team_bngl
    Route::get('/user/enviaspects/deleteaspect', 'EnviaspectsController@deleteaspect');
    Route::post('/user/enviaspects/deleteaspect/confirm/', 'EnviaspectsController@deleteaspectconf')->name('aspect.delete');
    Route::post('/user/enviaspects/deleteactivity', 'EnviaspectsController@deleteactivity')->name('enviaspects.archive');

    //Analysis
    Route::get('/user/enviaspects/analysis', 'EnviaspectsController@analysis');
    Route::any('user/enviaspects/search', 'EnviaspectsController@search');

    //delete button in register
    Route::post('user/enviaspects/delete', 'EnviaspectsController@delete')->name('deleteenviaspects');

    Route::post('/user/objectives/ai/assist', 'ObjectiveAiController@assist')->name('objectives.ai.assist');

    Route::get('/user/objectives/{id}/cycle', 'ObjectiveCycleController@edit')->name('objectives.cycle.edit');
    Route::post('/user/objectives/{id}/cycle', 'ObjectiveCycleController@update')->name('objectives.cycle.update');
    Route::get('/user/objectives/analysis', 'ObjectiveInsightsController@show')->name('objectives.analysis');
    Route::get('/user/objectives/departments', 'ObjectiveInsightsController@departments')->name('objectives.departments');
    Route::get('/user/objectives/strategy', 'StrategicObjectiveController@index')->name('objectives.strategy');
    Route::get('/user/objectives/strategy/{id}', 'StrategicObjectiveController@show')->where('id','[0-9]+')->name('objectives.strategy.show');
    Route::get('/user/objectives/strategy/{id}/link', 'StrategicObjectiveController@linkForm')->where('id','[0-9]+')->name('objectives.strategy.link');
    Route::post('/user/objectives/strategy/{id}/link', 'StrategicObjectiveController@link')->where('id','[0-9]+')->name('objectives.strategy.link.save');
    Route::post('/user/objectives/strategy/{id?}', 'StrategicObjectiveController@save')->where('id','[0-9]+')->name('objectives.strategy.save');
    Route::get('/user/objectives/all', 'ObjectiveInsightsController@show')->name('objectives.portfolio');

    //Objectives

    //Add
    Route::get('/user/module-drafts/{module}/{key}', 'ModuleDraftController@show')->where('module','risk|objectives|ohsrisk|enviaspects|complaint|corrective');
    Route::put('/user/module-drafts/{module}/{key}', 'ModuleDraftController@save')->where('module','risk|objectives|ohsrisk|enviaspects|complaint|corrective');
    Route::delete('/user/module-drafts/{module}/{key}', 'ModuleDraftController@destroy')->where('module','risk|objectives|ohsrisk|enviaspects|complaint|corrective');
    Route::get('/user/form-examples/{module}', 'FormExampleController@index')->where('module','risk|objectives')->name('form-examples.index');
    Route::get('/user/form-examples/{module}/{id}', 'FormExampleController@show')->where(['module'=>'risk|objectives','id'=>'[0-9]+'])->name('form-examples.show');
    Route::get('/user/objectives/{id}/draft-template', 'ObjectiveFormController@template')->where('id','[0-9]+')->name('objectives.draft-template');
    Route::get('/user/objectives/addobjectives', 'ObjectivesController@addobjectives');
    Route::post('/user/objectives/submit', 'ObjectivesController@Insertobjectives');

    //list of objectives
    Route::get('/user/objectives/folders/{type?}', 'ObjectivesController@departmentsfolder')->name('user.objectives.folders');
    Route::get('user/objects/getsubfolder/{dept}/{type?}', 'ObjectivesController@departmentssubfolder');
    Route::get('user/objects/getsubdivsionfolder/{dept}/{type?}', 'ObjectivesController@departmentsDivsionSubfolder');
    Route::get('user/objects/getsub-subdivsionfolder/{id}/{dept}/{division}/{type?}', 'ObjectivesController@departmentsSubDivisionSubfolder');
    Route::get('/user/objectives/listofobjectives/{dept}/{type?}/{division?}/{subdivision?}', 'ObjectivesController@regobjectives');
    Route::get('user/objectives/approve/{type?}', 'ObjectivesController@addsapprove');
    Route::post('user/objectives/approve/{type?}', 'ObjectivesController@updateapprove');
    Route::get('/user/objectives/review/{type?}', 'ObjectivesController@adds');
    Route::post('/user/objectives/review/{type?}', 'ObjectivesController@updateobjectives');
    Route::get('user/objectives/reject/{type?}', 'ObjectivesController@reject');
    Route::post('user/objectives/rejecting/{type?}', 'ObjectivesController@rejecting')->name('rejecting');
    Route::get('/user/objectives/resubmit/{type?}', 'ObjectivesController@resubmit');
    Route::post('/user/objectives/resubmit/{type?}', 'ObjectivesController@resubmitobjectives');
    //edit objective by posted user
    Route::get('/user/objectives/editobjective/{type?}', 'ObjectivesController@editobjective');
    Route::post('/user/objectives/updateobjective/{type?}', 'ObjectivesController@updateobjective');
    //delete quarters
    Route::get('/user/objectives/deletequarters/{id}', 'ModuleConfirmationController@periods');
    Route::post('/user/objectives/deletequarters/{id}', 'ObjectivesController@deletequarters')->name('objective.deletequarters');
    //change responsible person
    Route::get('/user/objectives/changeresponsibleperson/{id}/{type?}', 'ObjectivesController@changeresponsibleperson')->name('objective.changeresponsibleperson');
    Route::post('/user/objectives/updateresponsibleperson/{type?}', 'ObjectivesController@updateresponsibleperson')->name('objective.updateresponsibleperson');
    //performance report
    Route::get('/user/objectives/objreport', 'ObjectivesController@objectivesreport');
    Route::get('/user/objectives/add/{type?}', 'ObjectivesController@add');
    Route::post('/user/objectives/add/{type?}', 'ObjectivesController@updatereport');
    Route::get('/user/objectives/viewreport/{id}', 'ObjectivesController@viewreport')->name('user.objectiveanalysis.getreports');
    Route::post('/user/objectives/selectmonthfreqgraph', 'ObjectivesController@selectmonthfreqgraph')->name('user.objectiveanalysis.selectmonthfreqgraph');
    Route::post('/user/objectives/selectquarterfreqgraph', 'ObjectivesController@selectquarterfreqgraph')->name('user.objectiveanalysis.selectquarterfreqgraph');
    Route::post('/user/objectives/updateCAR/{id}', 'ObjectivesController@updateCAR')->name('updateCAR');
    //delete
    Route::get('user/objective/{id}/detail', 'ObjectivesController@detail')->name('user.objective.detail');
    Route::get('user/objective/{id}/exportPdf', 'ObjectivesController@exportPdf')->name('user.objective.exportPdf');
    Route::get('user/objectives/delete', 'ModuleConfirmationController@objective');
    Route::post('user/objectives/delete', 'ObjectivesController@delete')->name('deleteobjectives');

    //edit
    //edit issues
    // Route::get('user/context/editreq_issues','ContextController@editreq_issues')->name('editissues');
    Route::post('/user/objectives/editrequest_obj/{type?}', 'ObjectivesController@editrequest_obj');
    Route::get('/user/objectives/editobj/{type?}', 'ObjectivesController@editobj')->name('editobj');

    //repeat objectives
    Route::get('/user/objectives/repeat/{type?}', 'ObjectivesController@repeat');
    Route::post('/user/objectives/repeatobjectives', 'ObjectivesController@repeatobjectives');

    //ajax for changing status of objectives while selecting on Approve or Review button
    Route::post('/user/objectives/ajax-review', 'ObjectivesController@ajaxReview')->name('objectives.ajaxReview');
    Route::post('/user/objectives/ajax-approve', 'ObjectivesController@ajaxApprove')->name('objectives.ajaxApprove');
    Route::post('user/objectives/change-approver','ObjectivesController@changeApprover')->name('objectives.changeApprover');
    Route::post('user/objectives/change-reviewer','ObjectivesController@changeReviewer')->name('objectives.changeReviewer');
    Route::get('/user/objectives/{id}/show', 'ObjectivesController@show')->name('objectives.show');

    // export objective register
    Route::post('/user/objectives/export-data', 'ObjectivesController@exportData')->name('objective.exportData');

    //display the suggestions
    Route::post('/user/objectives/displayobjectivegroupnameajax', 'ObjectivesController@displayobjectivegroupnameajax')->name('objectives.displayobjectivegroupnameajax');
    Route::post('/user/objectives/displayobjectivegroupdetailsajax', 'ObjectivesController@displayobjectivegroupdetailsajax')->name('objectives.displayobjectivegroupdetailsajax');
    Route::post('/user/register-ai/{module}', 'RiskAiController@workflowRegisterReview')
        ->where('module', 'opportunity|corrective|complaint|incident|emergency|calibration')->name('workflow.register-ai');

    //opportunity
    Route::group(['prefix' => '/user/opportunity', 'as' => 'opportunity.'], function () {
        Route::get('/accomplished', 'OpportunityController@accomplished')->name('oppaccomplished');
        Route::get('/addopportunity', 'OpportunityController@addopportunity')->name('addopp');
        Route::post('/submit', 'OpportunityController@InsertOpportunity')->name('insertopp');
        Route::get('/review/{id}', 'OpportunityController@review')->name('reviewopp');
        Route::get('/resubmit/{id}', 'OpportunityController@resubmit')->name('resubmitopp');
        Route::post('/resubmit', 'OpportunityController@resubmitopportunity')->name('resubmitopp_post');
        Route::get('/editreg/{id}', 'OpportunityController@editreg')->name('editregopp');
        Route::post('/editreg', 'OpportunityController@updatereg')->name('editregopp_post');
        Route::get('/update/{id}', 'OpportunityController@adds')->name('inireviewopp')->middleware('protect.opportunityInitialReview');
        Route::post('/update', 'OpportunityController@updateopportunity')->name('inireviewopp_post')->middleware('protect.opportunityInitialReview');
        Route::get('/moreaction/{id}', 'OpportunityController@addsreview')->name('secreviewopp');
        Route::post('/updatereview', 'OpportunityController@updatereview')->name('secreviewopp_post');
        Route::get('/closure/{id}', 'OpportunityController@closurereview')->name('closreviewopp');
        Route::post('/closure', 'OpportunityController@closure')->name('closreviewopp_post');
        Route::get('/disapprove/{id}', 'OpportunityController@disapprove')->name('disapproveopp');
        Route::post('/disapproving', 'OpportunityController@disapproving')->name('disapproveopp_post');
        Route::post('/close/{id}', 'OpportunityController@close')->name('closeopp');
        Route::get('/analysis', 'OpportunityController@analysis')->name('oppanalysis');
        Route::post('/ajaxanalysis', 'OpportunityController@ajaxAnalysis')->name('ajax_oppanalysis');
        Route::get('/delete/{id}', 'OpportunityController@delete')->name('deleteopportunity');
        Route::get('/editreq/{id}', 'OpportunityController@editreq')->name('editopportunity');
        Route::post('/editrequest', 'OpportunityController@editrequest')->name('editopportunity_post');
        Route::get('editopport/{id}', 'OpportunityController@editopport')->name('usereditopp');
        Route::post('updateopport', 'OpportunityController@submitopport')->name('usereditopp_post');
        Route::get('/my-work', 'OpportunityController@myWork')->name('mywork');
        Route::get('/{type?}', 'OpportunityController@register')->name('oppindex');
        //edit responsibility
        Route::get('/changeresponsib/{id}', 'OpportunityController@editresp')->name('changeoppresponsibility');
        Route::post('/submitresp', 'OpportunityController@submittresp')->name('submitoppresponsibility');
        Route::get('/view/{id}', 'OpportunityController@view')->name('viewopp');
        Route::get('/{id}/detail', 'OpportunityController@detail')->name('detail');
        Route::get('/{id}/detail_pdf', 'OpportunityController@detailPdf')->name('detail.pdf');
        Route::get('/export-data/{format}', 'OpportunityController@exportData')->name('exportData');
    });

    //--ACTION SYSTEM

    Route::get('/user/auditmgmt/{type?}', 'AuditCatalogController@findings')->name('action.viewlist');
    Route::get('/user/actionsystem/closedissues/{year}', 'AuditCatalogController@closedFindings');
    Route::get('/user/actionsystem/folders', 'AuditCatalogController@closedFindings');
    // Route::get('user/actionsystem/getsubfolder/{dept}','ActionController@departmentssubfolder');
    Route::any('/user/actionsystem/view', 'ActionController@view');
    Route::get('/user/actionsystem/allclosedissue', 'AuditCatalogController@closedFindings');
    Route::any('/user/actionsystem/view2', 'ActionController@view2');
    Route::get('/user/actionsystem/reopen', 'AuditFindingWorkflowController@form')->defaults('finding_task','reopen');
    Route::post('/user/actionsystem/reopen', 'AuditFindingWorkflowController@save')->defaults('finding_task','reopen');
    Route::get('/user/actionsystem/reviewstatus', 'AuditFindingWorkflowController@form')->defaults('finding_task','review');
    Route::post('/user/actionsystem/reviewed_ok', 'AuditFindingWorkflowController@save')->name('user.audit.approved')->defaults('finding_task','review');
    Route::get('/user/actionsystem/reviewed_notok', 'AuditFindingWorkflowController@form')->defaults('finding_task','review');
    Route::post('user/actionsystem/reviewed_notok', 'AuditFindingWorkflowController@save')->defaults('finding_task','review');
    Route::get('/user/actionsystem/closure', 'AuditFindingWorkflowController@form')->defaults('finding_task','closure');
    Route::post('/user/actionsystem/closurereview', 'AuditFindingWorkflowController@save')->name('user.actionsystem.closurereview')->defaults('finding_task','closure');
    Route::get('/user/actionsystem/changes', 'AuditFindingWorkflowController@form')->defaults('finding_task','closure');
    Route::post('user/actionsystem/suggestchanges', 'AuditFindingWorkflowController@save')->name('actionsystem.suggestchanges')->defaults('finding_task','closure');
    //Route::get('/user/actionsystem/closed', 'ActionController@closed');
    Route::get('/user/actionsystem/addissue', 'AuditCatalogController@findingCreate');
    Route::post('/user/actionsystem/insert', 'ActionController@insertobservations');
    Route::get('/user/actionsystem/resubmit', 'AuditFindingWorkflowController@form')->defaults('finding_task','respond');
    Route::post('/user/actionsystem/resubmit', 'AuditFindingWorkflowController@save')->defaults('finding_task','respond');
    Route::get('/user/actionsystem/openissue', 'AuditCatalogController@myFindings');
    Route::get('/user/actionsystem/editopen', 'AuditFindingWorkflowController@form')->defaults('finding_task','respond');
    Route::post('/user/audit-management/analysis/word','AuditDocumentController@analysisWord')->middleware('throttle:12,1')->name('audit.analysis.word');
    Route::get('/user/audit-management/documents/{kind}/{format}','AuditDocumentController@download')->where('format','pdf|word|csv')->name('audit.document');
    Route::get('/user/actionsystem/{id}/detailopen', 'AuditCatalogController@findingShow')->name('user.actionsystem.detailopen');
    Route::get('/user/actionsystem/{id}/detailopen-pdf', 'AuditDocumentController@findingPdf')->name('user.actionsystem.exportPDF.detailopen');
    Route::post('user/actionsystem/displayrootcorrectiveajax', 'ActionController@displayrootcorrectiveajax')->name('audit.displayrootcorrectiveajax');
    Route::post('/user/actionsystem/updateopen', 'AuditFindingWorkflowController@save')->name('user.actionsystem.updateopenissue')->defaults('finding_task','respond');
    Route::get('/user/actionsystem/editrespondedissue', 'AuditFindingWorkflowController@form')->defaults('finding_task','respond');
    Route::post('/user/actionsystem/updaterespondedissue', 'AuditFindingWorkflowController@save')->name('user.actionsystem.updaterespondedissue')->defaults('finding_task','respond');
    Route::get('/user/actionsystem/closedissue', 'ActionController@closedissue');
    Route::get('/user/actionsystem/analysis', 'AuditCatalogController@findingAnalysis');
    Route::any('user/actionsystem/search', 'ActionController@search');
    Route::any('user/actionsystem/raised_search', 'ActionController@raised_search');
    Route::any('user/actionsystem/open_search', 'ActionController@open_search');
    Route::any('user/actionsystem/closed_search', 'ActionController@closed_search');
    Route::post('/user/audit-management/findings/manage-selected', 'AuditFindingWorkflowController@manageSelected')->name('audit.finding.manage-selected');
    Route::get('/user/audit-management/findings/{id}/{finding_task}','AuditFindingWorkflowController@form')->where('finding_task','respond|progress|review|hod|closure|assign|edit|reopen|archive|restore')->name('audit.finding.task');
    Route::post('/user/audit-management/findings/{id}/{finding_task}','AuditFindingWorkflowController@save')->where('finding_task','respond|progress|review|hod|closure|assign|edit|reopen|archive|restore')->name('audit.finding.task.save');
    Route::get('/user/actionsystem/hundred', 'AuditWorkflowController@confirm')->defaults('operation','progress100');
    Route::post('/user/actionsystem/hundred', 'AuditWorkflowController@execute')->defaults('operation','progress100');
    Route::get('/user/actionsystem/five', 'AuditWorkflowController@confirm')->defaults('operation','progress50');
    Route::post('/user/actionsystem/five', 'AuditWorkflowController@execute')->defaults('operation','progress50');
    Route::get('/user/actionsystem/two', 'AuditWorkflowController@confirm')->defaults('operation','progress25');
    Route::post('/user/actionsystem/two', 'AuditWorkflowController@execute')->defaults('operation','progress25');
    Route::get('/user/actionsystem/zero', 'AuditWorkflowController@confirm')->defaults('operation','progress0');
    Route::post('/user/actionsystem/zero', 'AuditWorkflowController@execute')->defaults('operation','progress0');
    Route::get('/user/actionsystem/delete', 'AuditWorkflowController@confirm')->defaults('operation','delete_finding')->name('deleteaction');
    Route::post('/user/actionsystem/delete', 'AuditWorkflowController@execute')->defaults('operation','delete_finding');
    Route::get('user/actionsystem/editreq', 'AuditFindingWorkflowController@form')->name('editaction')->defaults('finding_task','edit');
    Route::post('/user/actionsystem/editrequest', 'AuditFindingWorkflowController@save')->defaults('finding_task','edit');
    Route::get('/user/actionsystem/addauditobservation', 'ActionController@addauditobservation');
    Route::post('/user/actionsystem/insertobservations', 'ActionController@insertobservations');
    Route::get('/user/actionsystem/{id}/hod-review-form', 'AuditFindingWorkflowController@form')->name('user.actionsystem.hodreviewform')->defaults('finding_task','hod');
    Route::post('/user/actionsystem/{id}/hod-review-submit', 'AuditFindingWorkflowController@save')->name('user.actionsystem.hodreviewsubmit')->defaults('finding_task','hod');
    //edit responsibility
    Route::get('/user/actionsystem/editresp', 'AuditFindingWorkflowController@form')->defaults('finding_task','assign');
    Route::post('/user/actionsystem/submitresp', 'AuditFindingWorkflowController@save')->defaults('finding_task','assign');
    Route::get('/user/internalaudit/summary', 'AuditCatalogController@findingAnalysis');
    //export detail page report in custimized template
    Route::get('/user/actionsystem/export-audit-template/{id}','ActionController@exportauditreporttemplate')->name('user.actionsystem.exportreporttemplate.detailopen');
    //------------register table columns activation starts(making table dynamic)-----------//
    Route::get('/user/audit/register-table/active/{id}', 'ActionController@registertablecolumnactive')->name('audit.register.table.column.activation');
    Route::get('/user/audit/register-table/defaultview', 'ActionController@registertablecolumndefaultview')->name('audit.register.table.column.defaultview');
    Route::post('/user/audit/register-table/removecolumn','ActionController@removecolumn')->name('audit.register.table.column.removecolumn');
    Route::post('/user/audit/register-table/update-position','ActionController@updatePosition')->name('audit.register.table.column.updateposition');
    //------------ends register table columns activation-----------//
    //------------closed page register table columns activation starts(making table dynamic)-----------//
    Route::get('/user/audit/closed/register-table/active/{id}', 'ActionController@closedregistertablecolumnactive')->name('audit.closed.register.table.column.activation');
    Route::get('/user/audit/closed/register-table/defaultview', 'ActionController@closedregistertablecolumndefaultview')->name('audit.closed.register.table.column.defaultview');
    Route::post('/user/audit/closed/register-table/removecolumn','ActionController@closedremovecolumn')->name('audit.closed.register.table.column.removecolumn');
    Route::post('/user/audit/closed/register-table/update-position','ActionController@closedupdatePosition')->name('audit.closed.register.table.column.updateposition');
    //------------ends closed page register table columns activation-----------//

    // CORRECTIVE ACTION

    //List of issues
    // Route::get('/user/corrective/corrissues/{type?}', 'CorrectiveController@viewlist')->name('corrective.viewlist');
    Route::any('/user/corrective/ncr-ca-register/{type?}', 'CorrectiveController@viewlist');
    Route::get('/user/corrective/corrissues/{id}/show', 'CorrectiveController@show')->name('corrective.show');
    Route::get('/user/corrective/corrissues/{id}/investigation', 'CorrectiveController@displayInvestigation')->name('corrective.investigation');
    Route::get('/user/corrective/corrissues/{id}/investigation-report', 'CorrectiveController@displayInvestigationReport');
    Route::get('/user/corrective/corrissues/{id}/investigation-team-modification', 'CorrectiveController@changeInvestigationTeam')->name('corrective.change.investigation.team');
    Route::get('/user/corrective/corrissues/{id}/detail', 'CorrectiveController@detail')->name('corrective.detail');
    Route::get('/user/corrective/corrissues/{id}/detail-pdf', 'CorrectiveController@exportPdf')->name('corrective.exportPdf');
    Route::get('/user/corrective/corrissues/{type?}', 'CorrectiveController@ncrCARegister')->name('corrective.viewlist');
    Route::any('/user/corrective/view', 'CorrectiveController@view')->name('user.view');
    //Export functionality of register page
    Route::get('/user/corrective/export-data/{format}/{tab?}', 'CorrectiveController@exportData')->name('corrective.exportData');
    //add corrective
    Route::get('/user/corrective/addcorrective', 'CorrectiveController@addcorrective');
    Route::post('/user/corrective/insert', 'CorrectiveController@insertissue');
    //Initial Review
    Route::get('/user/corrective/approve', 'CorrectiveController@approve_');
    Route::post('/user/corrective/approvement', 'CorrectiveController@approvement');
    Route::get('/user/corrective/disapprovereason/{id}', 'CorrectiveController@disapprovereason');
    Route::post('/user/corrective/disapprove', 'CorrectiveController@disapprove')->name('user.corrective.disapprove');

    //Raised issue
    Route::get('/user/corrective/raisedissue', 'CorrectiveController@raisedissue');
    Route::get('/user/corrective/editraised', 'CorrectiveController@editraised');
    Route::post('/user/corrective/updateraised', 'CorrectiveController@updateraised')->name('user.corrective.updateraised');
    Route::get('/user/corrective/removeraised', 'CorrectiveController@removeraised');
    //Resubmit
    Route::get('/user/corrective/resubmit', 'CorrectiveController@resubmit');
    Route::post('/user/corrective/resubmit', 'CorrectiveController@resubmitissue');

    //Reopen
    Route::get('/user/corrective/reopen/{id}', 'CorrectiveController@reopen')->name('user.corrective.reopen');
    Route::post('/user/corrective/reopen', 'CorrectiveController@reopenissue')->name('user.corrective.post_reopen');

    //Submit investigation form
    Route::post('/user/corrective/submit-investigation', 'CorrectiveController@submitInvestigationForm')->name('user.corrective.submit_investigation_form');

    //Submit change investigation form
    Route::post('/user/corrective/submit-change-investigation', 'CorrectiveController@submitChangeInvestigationForm')->name('user.corrective.submit_change_investigation_form');
    //Delete attachments
    Route::post('/user/corrective/{id}/delete-issue','CorrectiveController@deleteIssueAttachment');
    Route::post('/user/corrective/{id}/delete-action','CorrectiveController@deleteActionAttachment');

    //My open issue
    Route::get('/user/corrective/openissue', 'CorrectiveController@openissue');
    //------------register table columns activation starts(making table dynamic)-----------//
    Route::get('/user/corrective/register-table/active/{id}', 'CorrectiveController@registertablecolumnactive')->name('corrective.register.table.column.activation');
    Route::get('/user/corrective/register-table/defaultview', 'CorrectiveController@registertablecolumndefaultview')->name('corrective.register.table.column.defaultview');
    Route::post('/user/corrective/register-table/removecolumn','CorrectiveController@removecolumn')->name('corrective.register.table.column.removecolumn');
    Route::post('/user/corrective/register-table/update-position','CorrectiveController@updatePosition')->name('corrective.register.table.column.updateposition');
    //------------ends register table columns activation-----------//
    //------------my-open ca table columns activation starts(making table dynamic)-----------//
    Route::get('/user/corrective/myopen-table/active/{id}', 'CorrectiveController@myopentablecolumnactive')->name('corrective.myopen.table.column.activation');
    Route::get('/user/corrective/myopen-table/defaultview', 'CorrectiveController@myopentablecolumndefaultview')->name('corrective.myopen.table.column.defaultview');
    Route::post('/user/corrective/myopen-table/removecolumn','CorrectiveController@removecolumnmyopen')->name('corrective.myopen.table.column.removecolumn');
    Route::post('/user/corrective/myopen-table/update-position','CorrectiveController@updatePositionMyOpen')->name('corrective.myopen.table.column.updateposition');
    //------------ends register table columns activation-----------//
    Route::get('/user/corrective/proposeaction', 'CorrectiveController@editopen');
    Route::post('user/corrective/displayrootcorrectiveajax', 'CorrectiveController@displayrootcorrectiveajax')->name('corrective.displayrootcorrectiveajax');
    Route::post('/user/corrective/updateopen', 'CorrectiveController@updateopen')->name('user.corrective.updateopenissue');
    Route::get('/user/corrective/editrespondedissue', 'CorrectiveController@editrespondedissue');
    Route::post('/user/corrective/updaterespondedissue', 'CorrectiveController@updaterespondedissue')->name('user.corrective.updaterespondedissue');
    Route::get('/user/corrective/edit/{id}', 'CorrectiveController@edit')->name('user.corrective.edit');
    Route::post('/user/corrective/update', 'CorrectiveController@update')->name('user.corrective.update');
    Route::get('/user/corrective/edit-proposed/{id}', 'CorrectiveController@editProposed')->name('user.corrective.edit_proposed');
    Route::post('/user/corrective/update-proposed', 'CorrectiveController@updateProposed')->name('user.corrective.update_proposed');

    //My closed issue
    Route::get('/user/corrective/closedissue', 'CorrectiveController@closedissue');
    //------------register table columns activation starts(making table dynamic)-----------//
    Route::get('/user/corrective/closed-table/active/{id}', 'CorrectiveController@closedtablecolumnactive')->name('corrective.closed.table.column.activation');
    Route::get('/user/corrective/closed-table/defaultview', 'CorrectiveController@closedtablecolumndefaultview')->name('corrective.closed.table.column.defaultview');
    Route::post('/user/corrective/closed-table/removecolumn','CorrectiveController@removecolumnclosed')->name('corrective.closed.table.column.removecolumn');
    Route::post('/user/corrective/closed-table/update-position','CorrectiveController@updatePositionClosed')->name('corrective.closed.table.column.updateposition');
    //------------ends register table columns activation-----------//
    // -----------------------Category filter in register page-------------------------//
     //------------register table columns activation starts(making table dynamic)-----------//
    Route::get('/user/corrective/category-table/active/{id}', 'CorrectiveController@categorytablecolumnactive')->name('corrective.category.table.column.activation');
    // Route::get('/user/corrective/register-table/defaultview', 'CorrectiveController@registertablecolumndefaultview')->name('corrective.register.table.column.defaultview');
    Route::post('/user/corrective/category-table/removecolumn','CorrectiveController@categoryremovecolumn')->name('corrective.category.table.column.removecolumn');
    // Route::post('/user/corrective/register-table/update-position','CorrectiveController@updatePosition')->name('corrective.register.table.column.updateposition');
    Route::get('/user/corrective/category-table/clear-filter', 'CorrectiveController@clearFilter')->name('corrective.category.clear.filter');
    Route::get('/user/corrective/category-table/last-selected-category', 'CorrectiveController@lastSelectedCategory')->name('corrective.category.last.selected');
    // ----------------------------------Ends Category filter in register page-------------------------//
    //Secondary review(Review Status)
    Route::get('/user/corrective/reviewstatus', 'CorrectiveController@reviewstatus');
    Route::post('/user/corrective/reviewed_ok', 'CorrectiveController@actionreviewed_ok')->name('user.corrective.approved');
    Route::get('/user/corrective/update_percentage/{id}', 'CorrectiveController@updatePercentage')->name('user.corrective.update_percentage');
    Route::post('/user/corrective/post_update_percentage', 'CorrectiveController@postUpdatePercentage')->name('user.corrective.post_update_percentage');
    Route::get('/user/corrective/reviewed_notok', 'CorrectiveController@notok_remarks');
    Route::post('user/corrective/reviewed_notok', 'CorrectiveController@notok_addremarks');
    //Closure review
    Route::get('/user/corrective/closure', 'CorrectiveController@closure');
    Route::get('/user/corrective/changes/{id}/{status?}', 'CorrectiveController@changes')->name('user.corrective.changes');
    Route::post('user/corrective/suggestchanges', 'CorrectiveController@suggestchanges')->name('corrective.suggestchanges');
    Route::post('/user/corrective/closed/{id}', 'CorrectiveController@closed')->name('user.corrective.closed');
    //search
    Route::any('user/corrective/search', 'CorrectiveController@search');
    Route::any('user/corrective/raised_search', 'CorrectiveController@raised_search');
    Route::any('user/corrective/open_search', 'CorrectiveController@open_search');
    Route::any('user/corrective/closed_search', 'CorrectiveController@closed_search');
    // //Analysis
    Route::get('/user/corrective/analysis', 'CorrectiveController@workflowAnalysis');
    Route::post('/user/corrective/analysis/review', 'CorrectiveController@workflowAnalysis')->middleware('throttle:8,1')->name('corrective.overview.review');
    //delete
    Route::get('user/corrective/delete', 'CorrectiveController@delete')->name('deletecorr');
    Route::post('/user/corrective/delete-selected', 'CorrectiveController@deleteSelected')->name('corrective.delete-selected');
    //edit responsibility
    Route::get('/user/corrective/editresp', 'CorrectiveController@editresp');
    Route::post('/user/corrective/submitresp', 'CorrectiveController@submittresp');

    Route::get('/user/corrective/ajax-enable-source/{id}','CorrectiveController@enableSource')->name('user.corrective.enableSource');
    Route::get('/user/corrective/get-product-ncr-fields/{category}/{mode?}/{id?}', 'CorrectiveController@getProductNcrFields');

    //Get title and description for corrective action for previous ncr
    Route::get('/user/corrective/get-previous-ncr-details','CorrectiveController@getPreviousNcrDetails');

    //Compliance
    Route::get('/user/compliance/home', 'ComplianceController@index')->name('compliancedashboard');
    Route::get('/user/compliance/getAttachment/{id}', 'ComplianceController@getAttachment')->name('compliance.getAttachment');

    //compliance_add
    Route::post('/user/compliance/ai/discover', 'ComplianceAiController@discover')->name('compliance.ai.discover');
    Route::get('/user/compliance/add', 'ComplianceController@add');
    Route::post('/user/compliance/submit', 'ComplianceController@Insert');
    Route::get('/user/compliance/get-legal-documents/{authority_id}', 'ComplianceController@getLegalDocuments');
    Route::get('/user/compliance/check-legal-document', 'ComplianceController@checkLegalDocument');
    Route::get('/user/compliance/get-regulatory','ComplianceController@getRegulatory');
    Route::get('/user/compliance/check-regulatory','ComplianceController@checkRegulatory');
    //compliance_myactions
    //Route::get('/user/compliance/myactions', 'ComplianceController@myactions');
    Route::post('user/compliance/reject', 'ComplianceController@reject')->name('user.compliance.reject');
    //Route::post('user/compliance/reverting', 'ComplianceController@reverting')->name('reverting');
    Route::post('user/compliance/approve', 'ComplianceController@approve')->name('user.compliance.approve');
    //Route::post('user/compliance/approve', 'ComplianceController@addapprove');
    Route::get('user/compliance/entryreview/{id}','ComplianceController@entryreview')->name('user.compliance.enteryreview');
    Route::post('user/compliance/entryreview', 'ComplianceController@addEntryReview')->name('user.compliance.addenteryreview');
    Route::get('user/compliance/change-responsibility/{id}','ComplianceController@changeResponsibility')->name('user.compliance.change_responsibility');
    Route::post('user/compliance/change-responsibility', 'ComplianceController@postChangeResponsibility')->name('user.compliance.post_change_responsibility');
    Route::post('user/compliance/change-legal-coordinator', 'ComplianceController@postChangeCoordinator')->name('user.compliance.post_change_coordinator');
    Route::get('user/compliance/send-add-compliance-emails', 'ComplianceController@sendReviewRequestMail')->name('user.compliance.send_add_compliance_emails');

    //compliance_raised
    //Route::get('/user/compliance/raised', 'ComplianceController@raised');

    //compliance_register
    Route::get('/user/compliancemgmt/{type?}', 'ComplianceController@regcompliance')->name('compliance.register');
    //Route::any('/user/compliance/filter', 'ComplianceController@view');
    Route::get('/user/compliance/hide', 'ComplianceController@hide');
    Route::get('/user/compliance/unhide', 'ComplianceController@unhide');
    Route::get('/user/compliance/choosevisibility', 'ComplianceController@choosevisibility');
    Route::post('/user/compliance/visible', 'ComplianceController@visible')->name('visible');
    Route::get('/user/compliance/edit', 'ComplianceController@addsedit');
    Route::post('/user/compliance/editcompliance', 'ComplianceController@editcompliance');
    // Route::get('/user/compliance/{owner} {Cid}', ['as' =>'complied','uses' => 'ComplianceController@complied']);
    Route::get('user/compliance/complied', 'ComplianceController@complied');
    Route::get('user/compliance/notcomply', 'ComplianceController@notcomply');
    Route::get('user/compliance/partiallycomply', 'ComplianceController@partiallycomply');
    Route::get('user/compliance/underreview', 'ComplianceController@underreview');
    Route::get('/user/compliance/review', 'ComplianceController@review');
    Route::post('user/compliance/review', 'ComplianceController@addreview')->name('user.compliance.addreview');
    //compliance_analysis
    Route::get('/user/compliance/companalysis', 'ComplianceController@analysis');
    //Route::any('user/compliance/search', 'ComplianceController@search');
    // Route::any('user/compliance/myactions_search', 'ComplianceController@myactions_search');
    //Reopen
    Route::get('/user/compliance/reopen', 'ComplianceController@reopen');
    Route::post('/user/compliance/reopen', 'ComplianceController@reopenlegal');
    //Delete
    // Route::get('/user/compliance/deletecomp','ComplianceController@deletecomp');
    // Route::post('/user/compliance/deletecomp','ComplianceController@deleteconf');
    //delete
    Route::get('user/compliance/delete', 'ComplianceController@delete')->name('deletecompliance');
    //edit request
    Route::get('user/compliance/editreq', 'ComplianceController@editreq')->name('editcompliance');
    Route::post('/user/compliance/editrequest', 'ComplianceController@editrequest');
    Route::get('user/compliance/reviewcompliancestatus/{id}', 'ComplianceController@reviewComplianceStatus')->name('user.compliance.review_status');
    Route::post('user/compliance/reviewcompliancestatus', 'ComplianceController@addReviewComplianceStatus')->name('user.compliance.add_review_status');
    Route::get('user/compliance/resubmit/{id}','ComplianceController@resubmit')->name('user.compliance.resubmit');
    Route::post('user/compliance/resubmit', 'ComplianceController@addResubmit')->name('user.compliance.add_resubmit');
    Route::post('user/compliance/addLicensePermit','ComplianceController@addLicensePermit')->name('user.compliance.addlicensepermit');
    Route::get('user/compliance/licensepermits/{type?}','ComplianceController@viewLicensePermits')->name('user.compliance.viewlicensepermit');
    Route::post('user/compliance/deletelicense','ComplianceController@deleteLicensePermits')->name('user.compliance.deletelicensepermit');
    Route::get('user/compliance/editlicensepermit/{id}','ComplianceController@editLicensePermit')->name('user.compliance.editlicensepermit');
    Route::post('user/compliance/updatelicensepermit','ComplianceController@updateLicensePermit')->name('user.compliance.updatelicensepermit');
    Route::get('user/compliance/renewlicensepermit/{id}','ComplianceController@renewLicensePermit')->name('user.compliance.renewlicensepermit');
    Route::post('user/compliance/renewedlicensepermit','ComplianceController@renewedLicensePermit')->name('user.compliance.renewedlicensepermit');
    Route::post('user/compliance/analysis-document/{format}', 'ComplianceWorkspaceController@analysisDocument')->name('compliance.analysis.document');
    Route::post('user/compliance/documents/{kind}/{format}', 'ComplianceWorkspaceController@document')->name('compliance.document');
    //Periodical Review
    //Route::get('user/compliance/periodicalreview/{id}', 'ComplianceController@showPeriodicalReview');
    //Route::post('/user/compliance/periodicalreview', 'ComplianceController@periodicalReview');
    Route::get('user/compliance/detail/{id}', 'ComplianceController@detail')->name('user.compliance.detail');
    Route::get('user/compliance/detail-pdf/{id}', 'ComplianceController@detailPdf')->name('user.compliance.detail.pdf');

    //OHS Risk
    Route::get('/user/ohsrisk/add/{type?}', 'OhsRiskController@add')->name('addohsrisk');
    Route::post('/user/ohsrisk/submit', 'OhsRiskController@insert');

    Route::get('/user/ohsrisk/list/{department}/{area}/{type?}', 'OhsRiskController@list');
    Route::get('/user/ohsrisk/list2/{location}', 'OhsRiskController@list2');
    Route::any('user/ohsrisk/filtr', 'OhsRiskController@filtr');
    Route::get('/user/ohsrisk/assessments/{assessmentId}', 'OhsRiskController@assessmentRecord')
        ->where('assessmentId', '[1-9][0-9]*')->name('ohsrisk.assessment');
    Route::get('/user/ohsrisk/masterlist/{type?}', 'OhsRiskController@masterlist')->name('ohsrisk.register');
    Route::any('/user/ohsrisk/masterfiltr', 'OhsRiskController@masterfiltr');
    Route::get('/user/ohsrisk/addmore/{type?}', 'OhsRiskController@addmore');
    Route::post('user/ohsrisk/submitmore', 'OhsRiskController@insertmore');
    Route::get('/user/ohsrisk/review/{type?}', 'OhsRiskController@adds');
    Route::post('/user/ohsrisk/initialreview', 'OhsRiskController@updateinitial');
    //Route::get('/user/ohsrisk/propose', 'OhsRiskController@propose');
    //Route::post('user/ohsrisk/propose_change', 'OhsRiskController@propose_change')->name('propose_change');
    Route::get('/user/ohsrisk/resubmit/{pagetype?}', 'OhsRiskController@resubmit');
    Route::post('/user/ohsrisk/resubmit', 'OhsRiskController@updateresubmit');
    Route::get('/user/ohsrisk/secondaryreview/{type?}', 'OhsRiskController@addsecondary');
    Route::post('/user/ohsrisk/secondaryreview', 'OhsRiskController@updatesecondary');
    Route::get('/user/ohsrisk/action/{type?}', 'OhsRiskController@action');
    Route::post('user/ohsrisk/control_pro', 'OhsRiskController@control_pro')->name('control_pro');
    //Route::get('/user/ohsrisk/info', 'OhsRiskController@info');
    //Route::any('user/ohsrisk/search', 'OhsRiskController@search');
    //Route::any('user/ohsrisk/mastersearch', 'OhsRiskController@mastersearch');
    //Route::get('/user/ohsrisk/deleterisk', 'OhsRiskController@deleterisk');
    //Route::post('/user/ohsrisk/deleterisk/confirm/', 'OhsRiskController@deleteriskconf')->name('risk.delete');
    Route::post('/user/ohsrisk/deleteactivity', 'OhsRiskController@deleteactivity')->name('ohsrisk.archive');
    Route::get('/user/ohsrisk/analysis', 'OhsRiskController@analysis');
    Route::post('user/ohsrisk/deleteohs', 'OhsRiskController@deleteohs')->name('deleteohs');
    Route::get('user/ohsrisk/editreq_ohs/{type?}', 'OhsRiskController@editreq_ohs')->name('editohs');
    Route::post('/user/ohsrisk/editrequest_ohs', 'OhsRiskController@editrequest_ohs');
    Route::get('/user/ohsrisk/folder/{type?}', 'OhsRiskController@folder')->name('ohsrisk.folder');
    //Route::post('/user/ohsrisk/createfolder', 'OhsRiskController@createfolder');
    Route::get('user/ohsrisk/subfolder/{dept}/{type?}', 'OhsRiskController@subfolder');
    Route::get('user/ohsrisk/organization-register/{department}/{division}/{subdivision?}', 'OhsRiskController@organizationRegister')->where(['department'=>'[0-9]+','division'=>'[0-9]+','subdivision'=>'[0-9]+'])->name('ohsrisk.organization');
    Route::get('user/ohsrisk/divisionsubfolder/{dept}/{type?}', 'OhsRiskController@divisionSubFolder');
    Route::get('user/ohsrisk/divsionsubdivisionfolder/{id}/{dept}/{type?}', 'OhsRiskController@subDivisionSubFolder');

    //Document management Routes
    Route::get('/user/doc/request/{id}/attachment/{index}','DocumentLibraryController@requestAttachment')->where('index','[0-9]+')->name('doc.request.attachment');
    Route::get('/user/doc/master/{id}/issued-file', 'DocumentLibraryController@issuedFile')->where('id', '[0-9]+')->name('doc.master.issued-file');
    Route::get('/user/doc/master/{id}/attachment/{index}','DocumentLibraryController@attachment')->where('index','[0-9]+')->name('doc.master.attachment');
    Route::post('/user/doc/master/bulk-delete/prepare','DocumentBulkController@prepare')->name('doc.master.bulk-delete.prepare');
    Route::post('/user/doc/master/bulk-delete','DocumentBulkController@delete')->name('doc.master.bulk-delete');
    Route::post('/user/doc/library/folder-colours/read','DocumentFolderColourController@index')->name('doc.folder-colours.read');
    Route::post('/user/doc/library/folder-colours','DocumentFolderColourController@store')->name('doc.folder-colours.store');
    Route::get('/user/doc/files','DocumentLibraryController@workspace')->name('doc.files');
    Route::post('/user/doc/library/usage','DocumentLibraryController@usage')->middleware('throttle:12,1')->name('doc.library.usage');
    Route::post('/user/doc/library/view','DocumentLibraryController@viewFile')->name('doc.library.view');
    Route::get('/user/doc/master/{id}/files/{file}/view','DocumentLibraryController@viewLinked')->name('doc.master.file.view');
    Route::get('/user/doc/master/{id}/files','DocumentLibraryController@index')->name('doc.master.files');
    Route::post('/user/doc/master/{id}/files','DocumentLibraryController@attach')->name('doc.master.files.attach');
    Route::delete('/user/doc/master/{id}/files/{file}','DocumentLibraryController@unlink')->name('doc.master.file.unlink');
    Route::get('/user/doc/master/{id}/files/{file}/download','DocumentLibraryController@download')->name('doc.master.file.download');
    Route::get('/user/doc/master/{id}/files/{file}/preview','DocumentLibraryController@preview')->name('doc.master.file.preview');
    Route::post('/user/doc/register-export', 'DocumentWorkspaceController@registerExport')->middleware('throttle:12,1')->name('doc.register.export');
    Route::get('/user/doc/governance-image/{filename}', 'DocumentWorkspaceController@image')->name('doc.governance-image');
    Route::get('/user/doc/records/{kind}/{id}', 'DocumentWorkspaceController@show')->where('kind','master|request|hub|draft')->where('id','[0-9]+')->name('doc.record');
    Route::get('/user/doc/records/{kind}/{id}/export/{format}', 'DocumentWorkspaceController@export')->where('kind','master|request|hub|draft')->where('id','[0-9]+')->where('format','pdf|word|excel|print')->name('doc.record.export');

    Route::get('/user/docmgmt', 'DocumentController@view')->name('doc.home');
    Route::post('/user/docmgmt/pins', 'DocumentController@saveMasterListPins')->name('doc.master-pins.save');
    Route::group(['prefix' => '/user/doc', 'as' => 'doc.'], function () {
        //Route::get('/test', 'DocumentController@test')->name('test');
        //Route::get('/laravel-timestamps', 'DocumentController@addTimestampsInMasterdocs');
        //Route::get('/dcr-change', 'DocumentController@dcrChange');
        //Route::get('/document-change', 'DocumentController@doumentChange');
        //Route::get('/dochistory-change', 'DocumentController@dochistoryChange');
        //Route::get('/home', 'DocumentController@view')->name('home');
        Route::get('/add', 'DocumentController@add')->name('add');
        //adding dcr
        Route::post('/adddcr', 'DocumentController@adddcr')->name('adddcr');
        //open
        Route::get('/open/{id}', 'DocumentController@open')->name('open');
        Route::post('/approve', 'DocumentController@hodreview')->name('approve');
        Route::get('/disapprove/{id}', 'DocumentController@disapprove')->name('disapprove');
        Route::get('/ok/{id}', 'DocumentController@ok')->name('ok');
        Route::get('/notok/{id}', 'DocumentController@notok')->name('notok');
        //explorer
        Route::get('/explorer', 'DocumentController@explorer')->name('explorer');
        // //review
        //approve function for  doc controller not hod review,its just name changed
        Route::get('/hodreview/{id}', 'DocumentController@addss')->name('addss');
        Route::post('/hodreview', 'DocumentController@hodreview')->name('hodreview');
        //dar register
        Route::get('/register', 'DocumentController@register')->name('register');
        //delete
        Route::get('/dardelete/{id}', 'DocumentController@dardelete')->name('dardelete');
        //Route::get('/daredit/{id}', 'DocumentController@daredit')->name('daredit');
        //history
        Route::get('/history', 'DocumentController@history')->name('history');
        Route::get('/addmaster', 'DocumentController@addmaster')->name('addmaster');
        //adding master doc
        Route::post('/addmasterlist', 'DocumentController@addmasterlist')->name('addmasterlist');
        //change request
        Route::get('/changereq/{id}', 'DocumentController@changereq')->name('change');
        Route::post('/changerequest', 'DocumentController@changerequest')->name('change_post');
        Route::get('/editchangerequest/{id}', 'DocumentController@editchangerequest')->name('editchangerequest');
        Route::post('/submitchangerequest', 'DocumentController@updatechangerequest')->name('updatechangerequest');
        Route::get('/deletechangerequest/{id}', 'DocumentController@deletechangerequest')->name('deletechangerequest');
        //remove request
        Route::get('/removereq/{id}', 'DocumentController@removereq')->name('remove');
        Route::post('/removalrequest', 'DocumentController@removalrequest')->name('removalrequest');
        Route::get('/editremoverequest/{id}', 'DocumentController@editremoverequest')->name('editremoverequest');
        Route::post('/submitremoverequest', 'DocumentController@updateremoverequest')->name('updateremoverequest');
        Route::get('/deleteremoverequest/{id}', 'DocumentController@deleteremoverequest')->name('deleteremoverequest');
        //delete request
        Route::get('/deletereq/{id}', 'DocumentController@deletereq')->name('delete');
        //edit
        Route::get('/editreq/{id}', 'DocumentController@editreq')->name('editdoc');
        Route::post('/editrequest', 'DocumentController@editrequest')->name('editrequest');
        //hod
        Route::get('/creview/{id}', 'DocumentController@creview')->name('creview');
        Route::get('/changeok/{id}', 'DocumentController@changeok')->name('changeok');
        Route::get('/changenotok/{id}', 'DocumentController@changenotok')->name('changenotok');
        //master review
        Route::get('/masterreview/{id}', 'DocumentController@masterreview')->name('masterreview');
        Route::post('/approvemaster', 'DocumentController@approvemaster')->name('approvemaster');
        Route::get('/disapprovemaster/{id}', 'DocumentController@disapprovemaster')->name('disapprovemaster');

        //add request
        //resubmit
        Route::get('/resubmit/{id}', 'DocumentController@resubmit')->name('resubmit');
        Route::post('/resubmit', 'DocumentController@resubmitdoc')->name('resubmitdoc');
        Route::get('/deleteaddrequest/{id}', 'DocumentController@deleteaddrequest')->name('deleteaddrequest');
        //hod
        Route::get('/rreview/{id}', 'DocumentController@rreview')->name('rreview');
        Route::get('/removeok/{id}', 'DocumentController@removeok')->name('removeok');
        Route::get('/removenotok/{id}', 'DocumentController@removenotok')->name('removenotok');
        Route::get('/removereview/{id}', 'DocumentController@removereview')->name('removereview');
        Route::get('/approveremove/{id}', 'DocumentController@approveremove')->name('approveremove');
        Route::get('/disapproveremove/{id}', 'DocumentController@disapproveremove')->name('disapproveremove');
        Route::get('/analysis', 'DocumentController@analysis')->name('analysis');

        //Governance Hub
        Route::get('/governancehub', 'DocumentController@governancehub')->name('governancehub');
        Route::get('/procedures/{id?}', 'DocumentController@procedures')->name('procedures');
        Route::post('/retrieve-document-number', 'DocumentController@retrieveDocumentNumber')->name('retrieveDocumentNumber');
        Route::post('/document-number-check', 'DocumentController@checkDocumentNumber')->name('checkDocumentNumber');
        Route::post('/save-document', 'DocumentController@saveDocument')->name('saveDocument');
        Route::post('/save-document-draft', 'DocumentController@saveDocumentDraft')->name('saveDocumentDraft');
        Route::post('/update-views/{id}', 'DocumentController@updateViews')->name('updateViews');
        Route::get('add-content/{id}', 'DocumentController@addContent')->name('add_content');
        Route::post('insert-content', 'DocumentController@insertContent')->name('insert_content');
        Route::get('documentuploadcontent/{id}', 'DocumentContentImportController@published')->name('documentuploadcontent');
        Route::post('insertdocumentexcelcontent', 'DocumentContentImportController@legacyPublished')->name('insertdocumentexcelcontent');
        Route::post('/update-content-text', 'DocumentController@updateContentText')->name('update_content_text');
        Route::post('/delete-content', 'DocumentController@deleteContent')->name('delete_content');
        Route::post('/trash-document','DocumentController@trashdocument')->name('trashdocument');
        Route::get('/trash-document-list','DocumentController@trashdocumentlist')->name('trashdocumentlist');
        Route::post('/restore-document','DocumentController@restoredocument')->name('restoredocument');
        Route::post('/delete-document','DocumentController@deletedocument')->name('deletedocument');
        Route::get('/edit-document/{id}','DocumentController@editdocument')->name('edit_document');
        Route::post('/edit-document-request','DocumentController@editdocumentrequest')->name('edit_document_request');
        Route::post('/review', 'DocumentController@addReview')->name('review');
        //-------change request governancehub----------//
        Route::post('/governancehubchangerequests','DocumentController@governancehubchangerequest')->name('document.governancehub.changerequest');
        //-------read request governancehub----------//
        Route::post('/governancehubreaderequest','DocumentController@governancehubreaderequest')->name('document.governancehub.readrequest');
        //------------------procedures export-----------------------//
        Route::get('/exportdocumentreportpdf/{id}', 'DocumentWorkspaceController@legacyHubPdf')->name('exportdocumentreportpdf');
        Route::get('/check-pdf-download-status', 'DocumentController@checkPdfDownloadStatus')->name('checkPdfDownloadStatus');
        //----------------------procedure search------------------------------------//
        Route::get('/search/procedures/{id}', 'DocumentController@searchprocedures')->name('searchprocedures');
        //----------------------procedure reference------------------------------------//
        Route::post('/governancehubdocumentreference', 'DocumentController@storedocumentreference')->name('storedocumentreference');
        //----------------------procedure definition------------------------------------//
        Route::post('/governancehubdocumentdefinition', 'DocumentController@storedocumentdefinition')->name('storedocumentdefinition');
        //--------------------------comment notification-------------------------------------------------//
        Route::post('/updateusercommentnotification', 'DocumentController@updateusercommentnotification')->name('updateusercommentnotification');
        //Draft content
        Route::get('document-draft', 'DocumentController@documentDraft')->name('document_draft');
        Route::get('/procedures-draft/{id}','DocumentController@proceduresDraft')->name('procedures_draft');
        Route::post('/get-cached-base64-image', 'DocumentController@getCachedBase64Image')->name('get_cached_base64_image');
        Route::post('/process-base64-image', 'DocumentController@processBase64Image')->name('process_base64_image');
        Route::post('/get-content-for-edit', 'DocumentController@getContentForEdit')->name('get_content_for_edit');
        Route::post('/load-edit-modal', 'DocumentController@loadEditModal')->name('load_edit_modal');
        Route::post('/update-content-position/{id?}', 'DocumentController@updateContentPosition')->name('update.content.position');
        Route::get('/add-content-draft/{id}', 'DocumentController@addContentDraft')->name('add_content_draft');
        Route::post('insert-content-draft', 'DocumentController@insertContentDraft')->name('insert_content_draft');
        Route::post('/update-draft-content-text', 'DocumentController@updateDraftContentText')->name('update_draft_content_text');
        Route::post('/delete-draft-content', 'DocumentController@deleteDraftContent')->name('delete_draft_content');
        Route::get('draftuploadcontent/{id}', 'DocumentContentImportController@show')->name('draftuploadcontent');
        Route::post('insertdraftexcelcontent', 'DocumentContentImportController@legacyUpload')->name('insertdraftexcelcontent');
        //---------------select draft reviewers and approvers----------------------//
        Route::post('/selectdraftreviewers','DocumentController@selectdraftreviewers')->name('selectdraftreviewers');
        Route::post('/insert-reviewer-approver', 'DocumentController@storereviewerapprover')->name('storereviewerapprover');
        //---------------End select draft reviewers and approvers----------------------//

        //---------------modify draft reviewers----------------------//
        Route::post('/modifydraftreviewers','DocumentController@modifydraftreviewers')->name('modifydraftreviewers');
        Route::post('/updatemodifieddraftreviewer', 'DocumentController@updatemodifieddraftreviewer')->name('updatemodifieddraftreviewer');
        //---------------End modify draft reviewers----------------------//

        //---------------modify draft approvers----------------------//
        Route::post('/modifydraftapprovers','DocumentController@modifydraftapprovers')->name('modifydraftapprovers');
        Route::post('/updatemodifieddraftapprover', 'DocumentController@updatemodifieddraftapprover')->name('updatemodifieddraftapprover');
        //---------------End modify draft approvers----------------------//

    //---------------draft review starts----------------------//
        Route::get('/review-draft/{id}', 'DocumentController@reviewDraft')->name('review_draft');
        Route::get('/review-reject-draft/{id}','DocumentController@reviewRejectDraft')->name('reviewrejectdraft');
        Route::post('/notok-addremarks-review','DocumentController@notok_addremarks')->name('insert_review_rejection_reason');
        Route::get('/review-accept-draft/{id}','DocumentController@reviewAcceptDraft')->name('reviewacceptdraft');
        Route::post('/review-accept-remarks-draft','DocumentController@reviewacceptremarksdraft')->name('reviewacceptremarksdraft');
        //---------------End draft review ----------------------//

        //---------------draft approve----------------------//
        Route::get('/approve-draft/{id}', 'DocumentController@approveDraftdetails')->name('approve_draft_details');
        Route::get('/approve-reject-draft/{id}','DocumentController@approveRejectDraft')->name('approverejectdraft');
        Route::post('/notok-addremarks','DocumentController@notok_approve')->name('insert_approval_reject_reason');
        Route::get('/approved-document-draft/{id}','DocumentController@approveDraft')->name('approvedraft');
        Route::post('/approve-accept-remarks-draft','DocumentController@approveacceptremarksdraft')->name('approveacceptremarksdraft');
        //---------------End draft approve----------------------//

        //---------------release draft document----------------------//
        Route::get('/releasechangerequestdraft/{id}','DocumentController@releasechangerequestdraft')->name('releasechangerequestdraft');
        Route::post('/releasenewdraftdocument','DocumentController@releasenewdraftdocument')->name('releasenewdraftdocument');
        //---------------End release draft document----------------------//
        //---------------Cancel change request----------------------//
        Route::get('/cancelchangerequesthub/{id}','DocumentController@cancelchangerequesthub')->name('cancelchangerequesthub');
        //---------------End Cancel change request----------------------//
        Route::get('/edit-draft/{id}','DocumentController@editDraft')->name('editdraft');
        Route::post('/edit-draft-content-text', 'DocumentController@editDraftContentText')->name('edit_draft_content_text');
        Route::post('/trash-draft','DocumentController@trashdraft')->name('trashdraft');
        Route::get('/trash-draft-list','DocumentController@trashdraftlist')->name('trashdraftlist');
        Route::post('/restore-draft','DocumentController@restoredraft')->name('restoredraft');
        Route::post('/delete-draft','DocumentController@deletedraft')->name('deletedraft');
        //------------------procedures-draft export-----------------------//
        Route::get('/exportdocumentdraftreportpdf/{id}', 'DocumentWorkspaceController@legacyDraftPdf')->name('exportdocumentdraftreportpdf');

    });
    Route::group(['prefix' => '/user/governancehub/comment', 'as' => 'documentcomment.'], function () {
        Route::post('add', 'GovernanceHubCommentController@store')->name('store');
        Route::get('delete/{id}', 'GovernanceHubCommentController@destroy')->name('destroy');
        Route::get('delete-reply/{id}', 'GovernanceHubCommentController@deleteReply')->name('delete_reply');
    });

    //---------------draft comments starts----------------------//
    Route::group(['prefix' => '/user/governancehub/draft/comment', 'as' => 'documentdraftcomment.'], function () {
        Route::post('add', 'GovernanceHubDraftCommentController@store')->name('store');
        Route::get('delete/{id}', 'GovernanceHubDraftCommentController@destroy')->name('destroy');
        Route::get('delete-reply/{id}', 'GovernanceHubDraftCommentController@deleteReply')->name('delete_reply');
    });
    //---------------End draft comments----------------------//

    //internal audit

    //Route::get('/test', 'CorrectiveController@test');

    Route::get('/user/internalaudit/home', 'AuditModuleController@index');

    //add audit
    Route::get('/user/internalaudit/addaudit', 'AuditModuleController@create');
    Route::get('/user/internalaudit/viewaudit/{id}', 'AuditCatalogController@auditorShow')->name('user.viewAudit');
    Route::post('/user/internalaudit/selectdeptdivisiondetails', 'InternalauditController@selectdeptdivisiondetails')->name('user.selectdeptdivisiondetails');
    Route::post('/user/internalaudit/selectdivisionareadetails', 'InternalauditController@selectdivisionareadetails')->name('user.selectdivisionareadetails');
    Route::post('/user/internalaudit/selectareachecklistdetails', 'InternalauditController@selectareachecklistdetails')->name('user.selectareachecklistdetails');
    Route::post('/user/internalaudit/submit', 'AuditModuleController@storeLegacy');
    Route::get('/user/internalaudit/notification', 'InternalauditController@notification');
    // audit schedule
    Route::get('/user/internalaudit/auditschedule/{year?}', 'AuditModuleController@legacySchedule')->name('user.internalaudit.auditschedule');
    Route::get('/user/auditschedule', 'AuditModuleController@index')->name('user.auditschedule');

    Route::any('user/internalaudit/filterschedule', 'AuditModuleController@legacySchedule');

    Route::get('/user/internalaudit/editschedule', 'AuditModuleController@legacyEdit');
    Route::post('/user/internalaudit/editschedule', 'AuditModuleController@legacyUpdate');

    Route::get('/user/internalaudit/editauditor', 'InternalauditController@editauditor');
    Route::post('/user/internalaudit/editauditor', 'InternalauditController@updateauditor');
    Route::get('/user/internalaudit/deletefile', 'AuditWorkflowController@confirm')->defaults('operation','delete_certificate');
    Route::post('/user/internalaudit/deletefile', 'AuditWorkflowController@execute')->defaults('operation','delete_certificate');

    Route::get('/user/internalaudit/accept', 'AuditWorkflowController@confirm')->defaults('operation','accept');
    Route::post('/user/internalaudit/accept', 'AuditWorkflowController@execute')->defaults('operation','accept');
    Route::get('/user/internalaudit/propose', 'AuditWorkflowController@confirm')->defaults('operation','request_changes');
    Route::post('/user/internalaudit/propose', 'AuditWorkflowController@execute')->defaults('operation','request_changes');

    // Route::get('user/internalaudit/disapprove','RiskController@disapprove');
    Route::post('user/internalaudit/reason', 'AuditWorkflowController@execute')->defaults('operation','request_changes')->name('reason');

    Route::get('/user/internalaudit/update', 'AuditModuleController@legacyEdit');
    Route::post('/user/internalaudit/update', 'AuditModuleController@legacyUpdate');

    Route::get('/user/internalaudit/complete', 'AuditWorkflowController@confirm')->defaults('operation','complete');
    Route::post('/user/internalaudit/complete', 'AuditWorkflowController@execute')->defaults('operation','complete');

    Route::get('/user/internalaudit/archive', 'AuditWorkflowController@confirm')->defaults('operation','archive');
    Route::post('/user/internalaudit/archive', 'AuditWorkflowController@execute')->defaults('operation','archive');

    // auditors list
    Route::get('/user/internalaudit/auditorslist', 'InternalauditController@auditorslist')
        ->name('internalaudit.auditorslist');

    Route::get('user/internalaudit/downloading', 'InternalauditController@downloading')->name('downloading');

    // add auditors
    Route::get('/user/internalaudit/addauditors', 'InternalauditController@addauditors');
    Route::post('/user/internalaudit/insertauditors', 'InternalauditController@insertauditors');

    //audit log
    Route::get('/user/internalaudit/auditlog', 'InternalauditController@auditlog');
    //closedaudits
    Route::get('/user/internalaudit/closedaudits', 'AuditModuleController@closed');

    Route::get('/user/internalaudit/close', 'AuditWorkflowController@confirm')->defaults('operation','close');
    Route::post('/user/internalaudit/close', 'AuditWorkflowController@execute')->defaults('operation','close');

    Route::get('/user/internalaudit/addobservations', 'InternalauditController@addss');
    Route::post('/user/internalaudit/addobservations', 'InternalauditController@addobservations');

    Route::get('/user/internalaudit/closencr', 'InternalauditController@closencr');

    // Route::get('/user/internalaudit/observations','InternalauditController@observations');

    Route::any('user/internalaudit/filtr', 'AuditModuleController@legacySchedule');
    Route::get('/user/internalaudit/filtring', 'AuditModuleController@legacySchedule');
    // Route::get('/url/internalaudit/observations','InternalauditController@observationview');

    //completedaudits
    Route::get('/user/internalaudit/completedaudits', 'AuditModuleController@closed');

    //analysis
    Route::get('/user/internalaudit/analysis', 'AuditModuleController@analysis');

    // //filter analysis
    Route::any('/user/internalaudit/analysisfilter', 'InternalauditController@analysisfilter');

    //search
    Route::any('user/internalaudit/search', 'InternalauditController@search');
    //search
    Route::any('user/internalaudit/auditorsearch', 'InternalauditController@auditorsearch');

    Route::any('user/internalaudit/logsearch', 'InternalauditController@logsearch');

    Route::any('user/internalaudit/csearch', 'InternalauditController@csearch');
    // Route::get('/user/internalaudit/document','InternalauditController@document')->name('document');

    //delete
    Route::get('/user/internalaudit/deleteaudit', 'AuditWorkflowController@confirm')->defaults('operation','delete')->name('deleteaudit');
    Route::post('/user/internalaudit/deleteaudit', 'AuditWorkflowController@execute')->defaults('operation','delete');
    //delete
    Route::get('user/internalaudit/deleteauditor', 'AuditWorkflowController@confirm')->defaults('operation','delete_auditor')->name('deleteauditor');
    Route::post('user/internalaudit/deleteauditor', 'AuditWorkflowController@execute')->defaults('operation','delete_auditor');

    //edit request
    Route::get('user/internalaudit/editreq', 'InternalauditController@editreq')->name('editschedule');
    Route::post('/user/internalaudit/editrequest', 'InternalauditController@editrequest');

    //checklist
    Route::get('user/checklistlibrary', 'AuditCatalogController@library')->name('audit.checklists');
    Route::post('/user/internalaudit/addchecklist', 'InternalauditController@addchecklist')->name('addchecklist');
    Route::post('/user/internalaudit/selectchecklistaddercategory', 'InternalauditController@selectchecklistaddercategory')->name('selectchecklistaddercategory');
    Route::get('/user/internalaudit/mainchecklistapprove/{id}', 'AuditCatalogController@legacyChecklistAction')->name('mainchecklistapprove')->defaults('checklist_operation','approve');
    Route::post('/user/internalaudit/editchecklistname', 'InternalauditController@editchecklistname')->name('editchecklistname');
    Route::get('/user/internalaudit/deletechecklistname/{id}', 'InternalauditController@deletechecklistname')->name('deletechecklistname');
    Route::post('/user/internalaudit/confirmdeletechecklistname', 'InternalauditController@confirmdeletechecklistname')->name('confirmdeletechecklistname');
    Route::get('/user/internalaudit/approvechecklistremoval/{id}', 'AuditCatalogController@legacyChecklistAction')->name('approvechecklistremoval')->defaults('checklist_operation','remove');
    Route::get('/user/internalaudit/cancelchecklistremoval/{id}', 'AuditCatalogController@legacyChecklistAction')->name('cancelchecklistremoval')->defaults('checklist_operation','cancel_removal');
    Route::get('/user/internalaudit/addchecklistsuggestions/{id}', 'InternalauditController@addchecklistsuggestions')->name('addchecklistsuggestions');
    Route::post('/user/internalaudit/storechecklistimprovements', 'InternalauditController@storechecklistimprovements')->name('storechecklistimprovements');
    Route::get('/user/internalaudit/checklistdetails/{id}', 'AuditCatalogController@checklistShow')->name('audit.checklist.detail');
    Route::post('/user/internalaudit/addchecklisttitle', 'InternalauditController@addchecklisttitle')->name('addchecklisttitle');
    Route::get('/user/internalaudit/editchecklisttitle/{id}', 'InternalauditController@editchecklisttitle')->name('editchecklisttitle');
    Route::post('/user/internalaudit/updatechecklisttitle', 'InternalauditController@updatechecklisttitle')->name('updatechecklisttitle');
    Route::get('/user/internalaudit/deletechecklisttitle/{id}', 'AuditCatalogController@checkpointRemoval')->name('deletechecklisttitle')->defaults('removal_kind','section');
    Route::post('/user/internalaudit/deletechecklisttitle/{id}','AuditCatalogController@checkpointRemoval')->defaults('removal_kind','section');
    Route::post('/user/internalaudit/ajaxaddchecklistpoint', 'InternalauditController@ajaxaddchecklistpoint')->name('ajaxaddchecklistpoint');
    Route::get('/user/internalaudit/addchecklistpoint/{id}', 'InternalauditController@addchecklistpoint')->name('addchecklistpoint');
    Route::post('/user/internalaudit/insertchecklistpoint', 'InternalauditController@insertchecklistpoint')->name('insertchecklistpoint');
    Route::get('user/internalaudit/checklistpurpose/{id}', 'InternalauditController@checklistpointpurpose')->name('checklistpointpurpose');
    Route::post('user/internalaudit/checklistpurpose/submit', 'InternalauditController@insertchecklistpointpurpose')->name('insertchecklistpointpurpose');
    Route::get('user/internalaudit/checklistitemsverified/{id}', 'InternalauditController@checklistitemsverified')->name('checklistpointitemsverified');
    Route::post('user/internalaudit/checklistitemsverified/submit', 'InternalauditController@insertchecklistitemsverified')->name('insertchecklistpointitemsverified');
    Route::get('user/internalaudit/checklistpointsedit/{id}', 'InternalauditController@checklistpointsedit')->name('checklistpointsedit');
    Route::post('user/internalaudit/checklistpointsedit/submit', 'InternalauditController@checklistpointsupdate')->name('checklistpointsupdate');
    Route::get('user/internalaudit/checklistpointsdelete/{id}', 'AuditCatalogController@checkpointRemoval')->name('checklistpointsdelete')->defaults('removal_kind','point');
    Route::post('/user/internalaudit/checklistpointsdelete/{id}','AuditCatalogController@checkpointRemoval')->defaults('removal_kind','point');
    Route::get('user/internalaudit/checklistexcelupload/{id}', 'InternalauditController@checklistexcelupload')->name('checklistexcelupload');
    Route::post('user/internalaudit/insertchecklistexcelupload', 'InternalauditController@insertchecklistexcelupload')->name('insertchecklistexceldatas');
    // Route::get('/user/internalaudit/checklistnewrecord/{id}', 'InternalauditController@checklistnewrecord')->name('checklistnewrecord');
    Route::get('/user/internalaudit/checklistnewrecord/{id}', 'AuditCatalogController@checklistRecords')->name('checklistnewrecord');
    Route::get('/user/internalaudit/createchecknewrecord/{id}/{auditid}', 'InternalauditController@createchecknewrecord')->name('createchecknewrecord');
    Route::post('/user/internalaudit/insertchecklistnewrecord', 'InternalauditController@insertchecklistnewrecord')->name('insertchecklistnewrecord');
    Route::post('/user/internalaudit/addchecklistnewrecordattachments', 'InternalauditController@addchecklistnewrecordattachments')->name('addchecklistnewrecordattachments');
    Route::get('/user/internalaudit/deletechecklistnewrecordattachments/{id}', 'InternalauditController@deletechecklistnewrecordattachments')->name('deletechecklistnewrecordattachments');
    Route::get('/user/internalaudit/ajax/deletechecklistnewrecordattachments/{id}', 'InternalauditController@ajaxdeletechecklistnewrecordattachments')->name('ajaxdeletechecklistnewrecordattachments');
    Route::get('/user/internalaudit/checklistnewrecordsdisplay/{id}', 'AuditCatalogController@checklistRecord')->name('checklistnewrecordsdisplay');
    Route::get('/user/internalaudit/savechecklistreportpdf', 'AuditDocumentController@recordPdf')->name('savechecklistreportpdf');
    Route::get('/user/internalaudit/checklistnewrecordsedit/{id}', 'AuditExecutionController@edit')->name('checklistnewrecordsedit');
    Route::post('/user/internalaudit/updatechecklistnewrecords', 'InternalauditController@updatechecklistnewrecords')->name('updatechecklistnewrecords');
    Route::get('/user/internalaudit/deletechecklistnewrecords', 'InternalauditController@deletechecklistnewrecords')->name('deletechecklistnewrecords');
    Route::get('/user/internalaudit/viewdeletedchecklistrecords/{id}/{checklistid}', 'InternalauditController@viewdeletedchecklistrecords')->name('viewdeletedchecklistrecords');
    Route::get('/user/internalaudit/movechecklistnewrecords', 'InternalauditController@movechecklistnewrecords')->name('movechecklistnewrecords');
    Route::get('/user/internalaudit/deletechecklistnewrecordsfr', 'InternalauditController@deletechecklistnewrecordsfr')->name('deletechecklistnewrecordsfr');
    Route::post('/user/audit-management/checklists/{checklistId}/start-record','AuditExecutionController@startFromLibrary')->name('audit.execution.library-start');
    Route::post('/user/audit-management/{id}/checklists/{checklistId}/record','AuditExecutionController@start')->name('audit.execution.start');
    Route::post('/user/audit-management/{id}/checklists/{checklistId}/unlink','AuditExecutionController@unlink')->name('audit.execution.unlink');
    Route::get('/user/internalaudit/linkchecklist/{id}', 'AuditExecutionController@show')->name('user.internalaudit.linkchecklist');
    Route::post('/user/internalaudit/linkchecklist/store', 'AuditExecutionController@link')->name('user.internalaudit.store.linkchecklist');
    Route::get('/user/internalaudit/linkchecklist/delete/{checklistid}/{auditid}', 'AuditExecutionController@legacyUnlink')->name('user.internalaudit.delete.linkchecklist');
    Route::get('/user/internalaudit/reschedule/{id}', 'AuditWorkflowController@confirm')->defaults('operation','reschedule')->name('user.internalaudit.reschedule');
    Route::post('/user/internalaudit/reschedule/{id}', 'AuditWorkflowController@execute')->defaults('operation','reschedule')->name('user.internalaudit.rescheduleRecord');

    /**--user routes for Management Review Module starts--*/
    Route::get('user/management', 'ManagementReviewController@brief')->name('management.brief');
    Route::get('user/management/meetings', 'ManagementReviewController@meetings')->name('management.meetings');
    //add management review schedule
    Route::get('user/management/addmanagementreview', 'ManagementReviewController@addmanagementreview')->name('management.addmanagementreview');
    Route::post('user/management/selectagenda', 'ManagementReviewController@selectagenda')->name('selectagenda');
    Route::post('user/management/addmanagementreview/submit', 'ManagementReviewController@insertmanagementreview')->name('insertmanagementreview');
    Route::post('user/management/selectmodifyagendadata', 'ManagementReviewController@selectmodifyagendadata')->name('selectagendamodifydata');
    Route::post('user/management/updateagendaajax', 'ManagementReviewController@updateagendaajax')->name('updateagendaajax');
    //cancel meeting
    Route::post('user/management/cancelmeetingreason', 'ManagementReviewController@cancelmeetingreason')->name('cancelmeetingreason');
    //record minutes
    Route::get('user/management/recordminutes/{id}', 'ManagementReviewController@recordminutes')->name('management.recordminutes');
    Route::get('user/management/my-agenda-reviews', 'ManagementReviewController@myAgendaReviews')->name('management.agenda.reviews');
    Route::post('user/management/meetings/{id}/agenda-reviews', 'ManagementReviewController@requestAgendaReview')->name('management.agenda.review.request');
    Route::post('user/management/meetings/{id}/agenda-reviews/{reviewId}/confirm', 'ManagementReviewController@confirmAgendaReview')->name('management.agenda.review.confirm');
    Route::post('user/management/meetings/{id}/agenda-items', 'ManagementReviewController@addReviewAgendaItem')->name('management.agenda.add');
    Route::post('user/management/meetings/{id}/decisions/{decision}', 'ManagementReviewController@saveReviewDecision')->name('management.decision.save');
    Route::post('user/management/meetings/{id}/decisions/{decision}/complete', 'ManagementReviewController@completeReviewFollowUp')->name('management.decision.complete');
    Route::post('user/management/addminutesajax', 'ManagementReviewController@addminutesajax')->name('management.addminutesajax');
    Route::post('user/management/getminutenotesajax', 'ManagementReviewController@getminutenotesajax')->name('management.getminutenotesajax');
    Route::post('user/management/displayminutenotesajax', 'ManagementReviewController@displayminutenotesajax')->name('management.displayminutenotesajax');
    //delete
    Route::post('user/management/deletemanagementreviewmeeting', 'ManagementReviewController@deletemanagementreviewmeeting')->name('management.deletereviewmeeting');
    //action plans
    Route::get('user/management/addcorrective/{id}', 'ManagementReviewController@addcorrective')->name('management.addcorrective');
    Route::post('user/management/insertcorrective', 'ManagementReviewController@insertcorrective')->name('management.insertcorrective');
    //Change Schedule
    Route::post('user/management/updateschedule', 'ManagementReviewController@updateschedule')->name('management.updateschedule');
    //Close
    Route::post('user/management/meetingcompleted/{id}', 'ManagementReviewController@meetingcompleted')->name('management.meetingcompleted');
    //Analysis
    Route::post('user/management/meetings/{id}/iso-conclusion', 'ManagementReviewController@saveIsoConclusion')->where('id', '[0-9]+')->name('management.iso-conclusion.save');
    Route::post('user/management/effectiveness/{kind}/{id}', 'ManagementReviewController@recordEffectiveness')->where(['kind' => 'direct|meeting', 'id' => '[0-9]+'])->name('management.effectiveness.save');
    Route::post('user/management/direct-reviews', 'ManagementReviewController@saveDirectReview')->name('management.direct-review.save');
    Route::post('user/management/direct-reviews/{id}/complete', 'ManagementReviewController@completeDirectAction')->name('management.direct-review.complete');
    Route::get('user/management/actions', 'ManagementReviewController@followUpActions')->name('management.actions');
    Route::get('user/management/champions', 'ManagementReviewController@champions')->name('management.champions');
    Route::post('user/management/champions/awards', 'ManagementReviewController@quarterlyAwardsAutomatic')->name('management.champions.nominate');
    Route::post('user/management/champions/awards/shortlist', 'ManagementReviewController@quarterlyAwardsAutomatic')->name('management.champions.shortlist');
    Route::post('user/management/champions/awards/{id}/confirm', 'ManagementReviewController@quarterlyAwardsAutomatic')->where('id', '[0-9]+')->name('management.champions.confirm');
    Route::get('user/management/analysis', 'ManagementReviewController@analysis')->name('management.analysis');
    /**--user routes for Management Review Module ends--*/

    /**-------User routes for Emergency Response Module starts-----------*/
    Route::get('/user/emergencyresponse/trial', 'EmergencyTrialController@show')->middleware(['auth:web,admin','mfa'])->name('emergency.trial');
    Route::post('/user/emergencyresponse/trial/request', 'EmergencyTrialController@requestAccess')
        ->middleware(['auth:web','mfa','throttle:5,1'])->name('emergency.trial.request');
    Route::get('user/emergencyresponse/register/{msg?}', 'EmergencyResponseController@register')->name('emergency.register');
    //---------------------Add emergency response----------------------//
    Route::get('user/emergencyresponse/addemergencyresponse', 'EmergencyResponseController@addemergencyresponse')->name('emergency.addemergencyresponse');
    Route::post('user/emergencyresponse/displayemergencysituations', 'EmergencyResponseController@displayemergencysituationsajax')->name('emergency.displayemergencysituationsajax');
    Route::post('user/emergencyresponse/insertemergencydetails', 'EmergencyResponseController@insertemergencydetails')->name('emergency.insertemergencydetails');
    //-------------------------Drill report starts--------------//
    //create drill report
    Route::get('user/emergencyresponse/createdrillreport/{id}/{serialnum}', 'EmergencyResponseController@createdrillreport')->name('emergency.createdrillreport');
    Route::post('user/emergencyresponse/insertreportdetails', 'EmergencyResponseController@insertreportdetails')->name('emergency.insertreportdetails');
    //drill report images upload
    Route::get('user/emergencyresponse/addrillreportimage/', 'EmergencyResponseController@adddrillreportimage')->name('emergency.adddrillreportimage');
    Route::post('user/emergencyresponse/upload/store','EmergencyResponseController@fileStore')->name('emergency.image.store');
    Route::post('user/emergencyresponse/image/delete','EmergencyResponseController@fileDestroy')->name('emergency.image.destroy');
    //view drill report
    Route::get('user/emergencyresponse/viewdrillreport/{id}', 'EmergencyResponseController@viewdrillreport')->name('emergency.viewdrillreport');
    Route::get('user/emergencyresponse/viewdetailedreport/{id}', 'EmergencyResponseController@viewdetailedreport')->name('emergency.viewdetailedreport');
    //add corrective actions
    Route::get('user/emergencyresponse/drillreport/addcorrective/{id}', 'EmergencyResponseController@addcorrectivedrillreport')->name('emergency.addcorrectivedrillreport');
    Route::post('user/emergencyresponse/drillreport/insertcorrective', 'EmergencyResponseController@insertcorrectivedrillreport')->name('emergency.insertcorrectivedrillreport');
    //-------------------------End Drill report--------------//
    /**----------User routes for Emergency Response Module ends-----------*/

    //user routes for incident report
    Route::get('/user/operational/{module}/analysis', 'OperationalRecordsController@analysis')
        ->where('module', 'incident|emergency')->name('operational.analysis');
    Route::get('/user/operational/calibration/records/{id}/photo', 'OperationalRecordsController@instrumentPhoto')
        ->where('id', '[0-9]+')->name('calibration.instrument.photo');
    Route::get('/user/operational/{module}/records/{id}', 'OperationalRecordsController@detail')
        ->where(['module' => 'incident|emergency|calibration', 'id' => '[0-9]+'])->name('operational.detail');

    Route::get('/user/incidents/register', 'IncidentReportController@index')->name('incidentregister');
    Route::get('/user/report/add', 'IncidentReportController@addreport');
    Route::post('/user/incident/submit', 'IncidentReportController@addreportconfirm')->name('incidentConfirm');
    Route::get('/user/incident/review/{id}/{dummy}', 'IncidentReportController@reviewReport');
    Route::post('/user/incident/reviewed', 'IncidentReportController@reviewedReport')->name('incidentReviewed');
    Route::get('/user/incident/change/investigators/{id}/{dummy}', 'IncidentReportController@changeInvestigators');
    Route::post('/user/incident/change/investigators/confirm', 'IncidentReportController@changedInvestigators')->name('changedInv');
    Route::get('/user/update/incident/report/{id}/{dummy}', 'IncidentReportController@updateIncidentReport');
    Route::get('/user/incidents/deletevitnessess', 'IncidentReportController@deleteWitness')->name('deleteVitnesses');
    Route::get('/user/updatesecond/incident/report/{id}/{dummy}', 'IncidentReportController@updateSecondIncidentReport');
    Route::get('/user/review/approve/investigation/{id}/{dummy}', 'IncidentReportController@reviewApproveInvestigation');
    Route::get('/user/incident/report/update/{id}/{dummy}', 'IncidentReportController@updateReviewedReport');
    Route::post('/user/incident/filtr', 'IncidentReportController@filter');
    Route::post('/user/incidents/updatedIncidentReport', 'IncidentReportController@updatedIncidentReport')->name('updatedReport');
    Route::post('/user/incidents/secondupdatedIncidentReport', 'IncidentReportController@updatedSecondIncidentReport')->name('updatedSecondReport');
    Route::get('/user/incidents/archived', 'IncidentReportController@archivedRecords')->name('incident.archived-records');
    Route::post('/user/incidents/records/{id}/manage', 'IncidentReportController@manageRecord')->where('id', '[0-9]+')->name('incident.manage-record');
    Route::post('/user/incidents/deleteIncidentReport', 'IncidentReportController@deleteIncidentReport')->name('deleteIncidentReport');
    Route::post('/user/update/reviewed/incident/report', 'IncidentReportController@updatedReviewedReport')->name('updatereviewedincidentreport');
    Route::post('/user/reviewed/investigation/report', 'IncidentReportController@reviewedApprovedInvestigation')->name('Investigationreview');
    Route::get('/user/review/approve/investigation/report/{id}/{dummy}', 'IncidentReportController@ApproveInvestigationreport');
    Route::post('/user/investigation/approve', 'IncidentReportController@approveRejIncident')->name('Investigationapprove');
    Route::get('/user/incidents/closed/incidents', 'IncidentReportController@closedincidents');
    Route::get('/user/incident/report/deleteincident/{id}/{dummy}', 'IncidentReportController@deleteincident');
    Route::get('/user/incident/correactions', 'IncidentReportController@mycorractions')->name('mycorractions');
    Route::get('/user/incident/closedcorrections', 'IncidentReportController@closedcorrections');
    //Route::get('/user/incident/corr/edit/{id}', 'IncidentReportController@editcorractions')->name('editcorractions');
    //Route::post('/user/incident/corr/update', 'IncidentReportController@corrupdate')->name('corrupdate');
    Route::get('/mr/edit/incident/report', 'IncidentReportController@mrEditIncident')->name('editincident');
    Route::post('/user/incident/edited', 'IncidentReportController@mrEditedIncident');
    Route::get('/user/incident/addcorrective/{id}/{dummy}', 'IncidentReportController@correctiveaction')->name('incident.corrective.create');
    Route::post('/user/incident/corrected', 'IncidentReportController@correctedAction')->name('incidentCorrected');
    Route::get('/user/incident/corrective/{id}', 'IncidentReportController@viewcorrective');

    //change reviewer
    Route::get('/user/incident/changereviewer/{id}', 'IncidentReportController@changereviewer');
    Route::post('/user/incident/changereviewer/update', 'IncidentReportController@changereviewerupdate');

    //change approver
    Route::get('/user/incident/changeapprover/{id}', 'IncidentReportController@changeapprover');
    Route::post('/user/incident/changeapprover/update', 'IncidentReportController@changeapproverupdate');

    //closure review
    Route::get('/user/incident/closurereview/{id}', 'IncidentReportController@closurereview');
    Route::post('/user/incident/closurereview/addinvestigatorsajax', 'IncidentReportController@addinvestigatorsajax')->name('incident.addinvestigatorsajax');
    Route::post('/user/incident/closurereview/confirmclosurereview', 'IncidentReportController@confirmclosurereview')->name('incident.confirmclosure');

    //change investigation reviewer
    Route::get('/user/incident/changeinvestigationreviewer/{id}', 'IncidentReportController@changeinvestigationreviewer');
    Route::post('/user/incident/changeinvestigationreviewer/update','IncidentReportController@changeinvestigationreviewerupdate')->name('incident.changeinvestigationreviewer');

    //change investigation approver
    Route::get('/user/incident/changeinvestigationapprover/{id}', 'IncidentReportController@changeinvestigationapprover');
    Route::post('/user/incident/changeinvestigationapprover/update','IncidentReportController@changeinvestigationapproverupdate')->name('incident.changeinvestigationapprover');

    //end

    //CONTEXT MANAGEMENT

    Route::group(['prefix' => '/user/change-log', 'as' => 'change-log.'], function () {
        Route::get('/', 'ChangeLogController@changelogreg')->name('index');
        Route::get('/analysis', 'ChangeLogController@changeAnalysis')->name('analysis');
        Route::get('/records/{id}', 'ChangeLogController@showRecord')->where('id', '[0-9]+')->name('record');
        Route::get('/records/{id}/show', 'ChangeLogController@show')->where('id', '[0-9]+')->name('legacy-preview');
        Route::get('/export/{format}', 'ChangeLogController@exportRegister')->where('format', 'pdf|word|excel|print')->name('export');
        Route::get('/records/{id}/attachment', 'ChangeLogController@attachment')->where('id', '[0-9]+')->name('attachment');
        Route::delete('/records/{id}/attachment', 'ChangeLogController@removeAttachment')->where('id', '[0-9]+')->name('attachment.remove');
        Route::get('/create', 'ChangeLogController@changelog')->name('create');
        Route::post('/create', 'ChangeLogController@insertrequest');
        Route::get('/edit', 'ChangeLogController@editreq_cr')->name('edit');
        Route::post('/edit', 'ChangeLogController@editrequest_cr');
        Route::post('/delete', 'ChangeLogController@deletecr')->name('delete');
        Route::get('/review', 'ChangeLogController@adds')->name('review');
        Route::post('/review', 'ChangeLogController@updatechangereq');
        Route::get('/approve', 'ChangeLogController@addsapprove')->name('approve');
        Route::post('/approve', 'ChangeLogController@updateapprove');
        Route::get('/closure/{id}', 'ChangeLogController@closurereview')->where('id', '[0-9]+')->name('closure');
        Route::get('/follow-up/{id}', 'ChangeLogController@needMoreAction')->where('id', '[0-9]+')->name('follow-up');
        Route::post('/follow-up', 'ChangeLogController@closure')->name('request-follow-up');
        Route::post('/closed/{id}', 'ChangeLogController@closed')->where('id', '[0-9]+')->name('closed');
        foreach (['zero', 'two', 'five', 'hundred'] as $progress) {
            Route::post('/progress/'.$progress.'/{id}', 'ChangeLogController@'.$progress)->where('id', '[0-9]+')->name($progress);
        }
        Route::get('/link/health-and-safety/{id}/{crid}', 'ChangeLogController@addohsrisk')->where('id', '[0-9]+')->name('link.ohs');
        Route::post('/link/health-and-safety', 'ChangeLogController@insertchlogohsrisk')->name('link.ohs.store');
        Route::get('/link/environment/{id}/{crid}', 'ChangeLogController@addenvaspect')->where('id', '[0-9]+')->name('link.environment');
        Route::post('/link/environment', 'ChangeLogController@insertchlogenvaspt')->name('link.environment.store');
    });

    Route::get('/user/context', 'ContextController@issuereg')->name('user.context.overview');

    //Issue Register
    Route::get('/user/contextmgmt', 'ContextController@issuereg')->name('user.context.index');
    Route::get('/user/context/interestparty', 'ContextController@interestparty')->name('user.context.parties');
    Route::get('/user/context/changelogreg', 'ChangeLogController@changelogreg')->name('user.context.changelogreg');
    Route::get('/user/context/closure/{id}', 'ChangeLogController@closurereview')->name('closreviewcontext');
    Route::post('/user/context/closure_post', 'ChangeLogController@closure')->name('closreviewcontext_post');
    Route::get('/user/context/closed/{id}', 'ChangeLogController@legacyAction')->where('id', '[0-9]+');
    Route::get('/user/context/{progress}/{id}', 'ChangeLogController@legacyProgress')
        ->where(['progress' => 'hundred|five|two|zero', 'id' => '[0-9]+']);
    Route::post('/user/context/closed/{id}', 'ChangeLogController@closed')->name('user.context.closed');
    Route::get('/user/context/needMoreAction/{id}', 'ChangeLogController@needMoreAction')->name('user.context.needMoreAction');

    Route::any('/user/context/view', 'ContextController@view')->name('user.view');
    Route::get('/user/context/changelog/{id}/show','ChangeLogController@show');
    Route::get('/user/context/analysis', 'ContextController@analysis')->name('user.context.analysis');
    Route::get('/user/context/issues/{id}/links', 'ContextController@issueLinksForm')
        ->where('id', '[0-9]+')->name('user.context.issue-links');
    Route::post('/user/context/issues/{id}/links', 'ContextController@saveIssueLinks')
        ->where('id', '[0-9]+')->name('user.context.save-issue-links');
    Route::get('/user/context/review-record/{subject}/{id}', 'ContextController@reviewRecord')
        ->where(['subject' => 'issues|requirements', 'id' => '[0-9]+'])->name('user.context.review-record');
    Route::post('/user/context/review-record/{subject}/{id}', 'ContextController@saveRecordReview')
        ->where(['subject' => 'issues|requirements', 'id' => '[0-9]+'])->name('user.context.save-record-review');
    Route::get('/user/context/records/{kind}/{id}', 'ContextController@record')
        ->where(['kind' => 'issues|parties|changes', 'id' => '[0-9]+'])->name('user.context.record');
    Route::get('/user/context/export/{kind}/{format}', 'ContextController@export')
        ->where(['kind' => 'issues|parties|changes', 'format' => 'pdf|word|excel|print'])->name('user.context.export');
    Route::get('/user/context/changelog/{id}/attachment', 'ChangeLogController@attachment')->name('user.context.attachment');
    Route::delete('/user/context/changelog/{id}/attachment', 'ChangeLogController@removeAttachment')->name('user.context.attachment.remove');

    //Addissue
    Route::get('/user/context/addissue', 'ContextController@addissue');
    Route::post('/user/context/insertissue', 'ContextController@insertissue');
    //Addparty
    Route::get('/user/context/addparty', 'ContextController@addparty');
    Route::post('/user/context/insertparty', 'ContextController@insertparty');
    Route::get('/user/context/addmoreparty', 'ContextController@addmoreparty');
    Route::post('/user/context/insertmoreparty', 'ContextController@insertmoreparty');
    //ChangeLog
    Route::get('/user/context/changelog', 'ChangeLogController@changelog');
    Route::post('/user/context/insertrequest', 'ChangeLogController@insertrequest');
    //Review
    Route::get('/user/context/review', 'ChangeLogController@adds');
    Route::post('/user/context/review', 'ChangeLogController@updatechangereq');
    //Approval
    Route::get('user/context/approve', 'ChangeLogController@addsapprove');
    Route::post('user/context/approve', 'ChangeLogController@updateapprove');
    //delete
    Route::post('user/context/delete', 'ContextController@delete')->name('deleteissue');
    Route::post('user/context/issues/bulk-delete', 'ContextController@deleteSelectedIssues')->name('user.context.issues.bulk-delete');
    Route::post('user/context/deleteparty', 'ContextController@deleteparty')->name('deleteparty');
    Route::post('user/context/deletecr', 'ChangeLogController@deletecr')->name('deletecr');
    //edit issues
    Route::get('user/context/editreq_issues', 'ContextController@editreq_issues')->name('editissues');
    Route::post('/user/context/editrequest_issues', 'ContextController@editrequest_issues');
    //edit party
    Route::get('user/context/editreq_party', 'ContextController@editreq_party')->name('editparty');
    Route::post('/user/context/editrequest_party', 'ContextController@editrequest_party');
    //edit cr
    Route::get('user/context/editreq_cr', 'ChangeLogController@editreq_cr')->name('editcr');
    Route::post('/user/context/editrequest_cr', 'ChangeLogController@editrequest_cr');

    Route::post('user/context/hundred/{id}', 'ChangeLogController@hundred')->name('user.context.hundred');
    Route::post('user/context/five/{id}', 'ChangeLogController@five')->name('user.context.five');
    Route::post('user/context/two/{id}', 'ChangeLogController@two')->name('user.context.two');
    Route::post('user/context/zero/{id}', 'ChangeLogController@zero')->name('user.context.zero');
    Route::post('user/context/closure', 'ChangeLogController@closure')->name('user.context.closure_post');
    //changelog add ohs
    Route::get('/user/context/changelog/addohsrisk/{id}/{crid}', 'ChangeLogController@addohsrisk')->name('user.context.link.ohs');
    Route::post('user/context/changelog/ohsrisk/submit', 'ChangeLogController@insertchlogohsrisk');
    //changelog add envaspect
    Route::get('/user/context/changelog/addenvaspect/{id}/{crid}', 'ChangeLogController@addenvaspect')->name('user.context.link.environment');
    Route::post('/user/context/changelog/envaspect/insert', 'ChangeLogController@insertchlogenvaspt');

    //waste management
    //add waste
    Route::get('/user/waste/addwastemaster', 'WasteController@addwastemaster');
    Route::post('/user/waste/insertwastemaster', 'WasteController@insertwastemaster');
    Route::get('/user/waste/transferwasterequest', 'WasteController@wasterequestform');
    Route::post('/user/waste/insertwasterequest', 'WasteController@insertwasterequest');
    //waste register blade
    Route::get('/user/waste/register', 'WasteController@register')->name('waste.register');
    Route::get('/user/wastemgmt', 'WasteController@register');
    Route::get('/user/waste/transferrequest', 'WasteController@folder');
    Route::get('/user/waste/transferschedule/{year}', 'WasteController@transferschedule');
    Route::get('/user/waste/deletetransferrequest/{id}', 'WasteController@deleteTransferRequest')->name('deletetransferrequest');
    Route::get('/user/waste/edittransferrequest/{id}', 'WasteController@editTransferRequest')->name('edittransferrequest');
    Route::post('/user/waste/updatetransferrequest', 'WasteController@updatetransferrequest')->name('updatetransferrequest');

    //delete  by mr
    Route::get('/user/waste/delete', 'WasteController@delete')->name('deletewaste');
    //edit by mr
    Route::get('/user/waste/editw', 'WasteController@editwastemr')->name('editw');
    Route::post('/user/waste/updatewaste', 'WasteController@updatewaste');
    //Route::post('/user/waste/submitwaste', 'WasteController@submitwaste');
    //HOD approve
    Route::get('/user/waste/hodapprove', 'WasteController@hodapproveform');
    Route::post('/user/waste/hodapproverequest', 'WasteController@hodapproveaction');
    Route::post('/user/waste/hodapprovereject', 'WasteController@hodapprovereject');
    Route::get('/user/waste/hodeditrequest', 'WasteController@hodeditrequestfrm');
    Route::post('/user/waste/hodupdaterequest', 'WasteController@hodupdaterequest');
    Route::get('/user/waste/hoddeleterequest', 'WasteController@hoddeleterequest');
    //Disposal/sales
    Route::get('/user/waste/disposalsalesrequest', 'WasteController@disposalsalesform');
    Route::post('/user/waste/insertdisposalsalesrequest', 'WasteController@insertdisposalsales');
    //review
    //Route::get('/user/waste/review', 'WasteController@reviewcheck');
    Route::get('/user/waste/review', 'WasteController@reviewform');
    Route::post('/user/waste/reviewrequest', 'WasteController@reviewaction');
    Route::post('/user/waste/reviewreject', 'WasteController@reviewreject');
    //approve
    Route::get('/user/waste/approve', 'WasteController@approveform');
    Route::post('/user/waste/approverequest', 'WasteController@approveaction');
    Route::post('/user/waste/approvereject', 'WasteController@approvereject');
    //edit request
    Route::get('/user/waste/editrequest', 'WasteController@editrequestfrm');
    Route::post('/user/waste/updaterequest', 'WasteController@updaterequest');
    //delete request
    Route::get('/user/waste/deleterequest', 'WasteController@deleterequest');
    //dispose
    Route::post('/user/waste/wastedispose', 'WasteController@wastedispose')->name('wastedispose');
    //analysis
    Route::get('/user/waste/analysis', 'WasteController@analysis');

    Route::get('/user/vendormgmt', 'VendorController@register')->name('vendor.index');
    Route::group(['prefix' => '/user/vendor', 'as' => 'vendor.'], function () {
        //vendor
        //add vendor
        Route::get('/addvendor', 'VendorController@addvendor');
        Route::post('/submit', 'VendorController@insertvendor');
        //vendor register blade
        Route::get('/register', 'VendorController@register');

        //vendor history blade
        Route::get('/history', 'VendorController@history');
        //edit vendor
        Route::get('/editvendor', 'VendorController@editvendor');
        Route::post('/edit', 'VendorController@updatevendor');

        Route::get('/approvals', 'VendorController@approvalQueue')->name('approvals');

        //review vendor
        Route::get('/reviewvendor/{id}', 'VendorController@reviewVendor')->name('reviewvendor');
        Route::post('/review', 'VendorController@review')->name('review');

        //approve vendor
        Route::get('/approvevendor/{id}', 'VendorController@approvevendor')->name('approvevendor');
        Route::post('/approve', 'VendorController@approve')->name('approve');
        Route::post('/records/{id}/return', 'VendorController@returnForChanges')->where('id', '[0-9]+')->name('return');

        //ajax
        Route::post('/ajax-score', 'VendorController@ajaxEvalProc')->name('ajax_score');
        Route::get('/ajax-vendor', 'VendorController@ajaxVendor')->name('ajax');

        //search
        Route::any('/search', 'VendorController@search');
        //filter
        Route::any('/filtr', 'VendorController@filtr');

        //re-evaluate route for enduser
        //product
        Route::get('/reevaluate', 'VendorController@adds');
        //service provider
        Route::get('/reevaluate1', 'VendorController@addp');

        //delete  by mr
        Route::redirect('/delete', '/user/vendormgmt')->name('deletevendor');
        Route::get('/archived', 'VendorController@archived')->name('archived');
        Route::get('/automation', 'VendorAutomationController@index')->name('automation.index');
        Route::post('/records/{id}/qualifications', 'VendorAutomationController@qualification')->where('id', '[0-9]+')->name('automation.qualification');
        Route::get('/procurement', 'VendorProcurementController@index')->name('procurement.import');
        Route::post('/procurement', 'VendorProcurementController@import')->name('procurement.save');
        Route::get('/procurement/template', 'VendorProcurementController@template')->name('procurement.template');
        Route::get('/records/{id}/scorecard', 'VendorProcurementController@scorecard')->where('id', '[0-9]+')->name('procurement.scorecard');
        Route::post('/records/{id}/scorecard/risks', 'VendorProcurementController@linkRisk')->where('id', '[0-9]+')->name('procurement.link-risk');
        Route::post('/records/{id}/scorecard/review', 'VendorProcurementController@review')->where('id', '[0-9]+')->middleware('throttle:8,1')->name('procurement.review');
        Route::get('/records/{id}', 'VendorController@detail')->where('id', '[0-9]+')->name('detail');
        Route::get('/records/{id}/quick-view', 'VendorController@quickView')->where('id', '[0-9]+')->name('quick-view');
        Route::post('/records/{id}/external-identity', 'VendorController@saveExternalIdentity')->where('id', '[0-9]+')->name('external-identity');
        Route::post('/records/{id}/archive', 'VendorController@manageArchive')->where('id', '[0-9]+')->name('manage-archive');
        //edit by mr
        Route::get('/editv', 'VendorController@editv')->name('editv');
        Route::post('/editven', 'VendorController@editven');

        //vendor report
        Route::get('/report', 'VendorController@report');
        Route::get('/viewreport', 'VendorController@viewreport');

        //to select proc by vendor evaluator
        Route::post('/role', 'VendorController@procrole');

        //on clicking reevaluate
        Route::get('/peval/{history_id?}/{reviewed?}', 'VendorController@peval')->name('peval');
        Route::get('/seval', 'VendorController@seval');
        //submitting the reevaluation checkbox result(hse_eval blade)
        Route::post('/sendhse', 'VendorController@evalhse');
        //submitting the reevaluation checkbox result(hse_eval blade)
        Route::post('/send', 'VendorController@evalenduser');

        //to select proc by vendor evaluator
        Route::get('/analysis', 'VendorController@analysis')->name('analysis');
        Route::get('/export-register', 'VendorController@exportRegister')->name('export-register');
        Route::get('/my-evaluations', 'VendorController@evaluationQueue')->name('my-evaluations');
        Route::get('/evaluations/approval-queue', 'VendorCycleController@approvalQueue')->name('cycle.approval-queue');
        Route::get('/evaluations/evidence/{evidenceId}', 'VendorCycleController@downloadEvidence')->where('evidenceId', '[0-9]+')->name('cycle.evidence');
        Route::get('/evaluation-cycles/{cycleId}/decision', 'VendorCycleController@review')->where('cycleId', '[0-9]+')->name('cycle.review');
        Route::post('/evaluation-cycles/{cycleId}/decision', 'VendorCycleController@decide')->where('cycleId', '[0-9]+')->name('cycle.decide');
        Route::get('/evaluation-cycles/{cycleId}/{role}', 'VendorCycleController@show')->where('cycleId', '[0-9]+')->name('cycle.show');
        Route::post('/evaluation-cycles/{cycleId}/{role}', 'VendorCycleController@save')->where('cycleId', '[0-9]+')->name('cycle.save');

        // Request Evaluation
        Route::post('/request-evaluation', 'VendorController@requestEvaluation')->name('request.evaluation');
    });

    //HR Routes

    //add job
    Route::get('/user/hr/addjob', 'HrController@addjob');
    Route::post('/user/hr/jobsubmit', 'HrController@insertjob');
    Route::get('/user/hr/jobs/{job}/edit', 'HrController@editJob')->where('job', '[0-9]+')->name('hr.jobs.edit');
    Route::patch('/user/hr/jobs/{job}', 'HrController@updateJob')->where('job', '[0-9]+')->name('hr.jobs.update');
    //add training
    Route::get('/user/hr/addtraining', 'HrController@addtraining');
    Route::post('/user/hr/trainingsubmit', 'HrController@inserttraining');
    //edit training
    Route::get('/user/hr/edittraining', 'HrController@edittraining');
    Route::post('/user/hr/updatetraining', 'HrController@updatetraining');
    //update status
    Route::get('/user/hr/updatestatus', 'HrController@updatestatus');
    Route::post('/user/hr/sendstatus', 'HrController@eval');
    //evaluate training
    Route::get('/user/hr/evaluate', 'HrController@evaluate');
    Route::post('/user/hr/evalqs', 'HrController@evalqstns');
    //add questions by training coordinator
    Route::get('/user/hr/addqstn', 'HrController@addqstns');
    Route::post('/user/hr/submitqstn', 'HrController@insertqstns');
    //delete qstn
    Route::delete('/user/hr/CarryQstnID', 'HrController@CarryQstnID');
    //edit questions
    Route::post('/user/hr/editqstns', 'HrController@updateqstns');
    //add employee list
    Route::get('/user/hr/emplist', 'HrController@emplist');
    Route::post('/user/hr/addemp', 'VendorController@addemp');
    // register blade
    Route::get('/user/hr/register', 'HrController@register');
    Route::get('/user/hr/trainingregister', 'HrController@tregister');
    Route::get('/user/hrjmgmt', 'HrController@register')->name('hr.register');
    Route::get('/user/hrtmgmt', 'HrController@tregister');
    Route::get('/user/employeelist', 'HrController@employeelist');
    //delete training by mr
    Route::delete('/user/hr/deletetraining', 'HrController@deletetraining')->name('deletetraining');
    //edit training by mr
    Route::get('/user/hr/editt', 'HrController@edittraining_mr')->name('editt');
    Route::post('/user/hr/editmrtraining', 'HrController@editmrtraining');
    //delete job by mr
    Route::delete('/user/hr/deletejob', 'HrController@deletejob')->name('deletejob');
    //edit job by mr
    Route::get('/user/hr/editj', 'HrController@editjob_mr')->name('editj');
    Route::post('/user/hr/editmrjob', 'HrController@editmrjob');
    //search
    Route::any('user/hr/jobsearch', 'HrController@jobsearch');

    //complaint management
    Route::get('/user/complaintmgmt', 'ComplaintController@register')->name('user.compliancemgmt');
    Route::get('/user/complaint/list', 'ComplaintController@list');
    Route::get('/user/complaint/my', 'ComplaintController@my');
    Route::get('/user/complaint/analysis', 'ComplaintController@workflowAnalysis');
    Route::get('/user/complaint/closedc', 'ComplaintController@closedc');
    Route::get('/user/complaint/add', 'ComplaintController@add');
    Route::post('/user/complaint/insertcomplaint', 'ComplaintController@insertcomplaint');
    Route::get('/user/complaint/addcustomer', 'ComplaintController@addcustomer');
    Route::post('/user/complaint/insertcustomer', 'ComplaintController@insertcustomer');
    Route::post('/user/complaint/delete', 'ComplaintController@delete')->name('deletecustomer');
    Route::post('/user/complaint/addcustomerexcel','ComplaintController@addCustomerExcel');
    Route::get('/user/complaint/getAllCustomersForAddComplaint','ComplaintController@getAllCustomersForAddComplaint');
    Route::post('/user/complaint/viewcustomermodal','ComplaintController@viewCustomerRequest');
    Route::get('/user/complaint/getAllCustomers','ComplaintController@getAllCustomers');
    Route::get('/user/complaint/deletecomplaint', 'ComplaintController@deletecomplaint')->name('deletecomplaint');
    Route::post('/user/complaint/editreq', 'ComplaintController@editreq')->name('editcustomer');
    Route::get('/user/complaint/editreq_session', 'ComplaintController@editreqFromSession')->name('editcustomer_session');
    Route::get('/user/complaint/editreqcomplaint', 'ComplaintController@editreqcomplaint')->name('editreqcomplaint');
    Route::post('/user/complaint/editrequest', 'ComplaintController@editrequest');
    Route::post('/user/complaint/editrequestcomplaint', 'ComplaintController@editrequestcomplaint')->name('editrequestcomplaint');
    Route::get('/user/complaint/getDataFromTableAjax', 'ComplaintController@getDataFromTableAjax');
    Route::get('/user/complaint/getCustomerAjax', 'ComplaintController@getCustomerAjax');
    Route::post('/user/complaint/addcustomerajax','ComplaintController@addCustomerAjax');
    Route::get('/user/complaint/getCategoryAjax','ComplaintController@getCategoryAjax');
    Route::get('/user/complaint/getPreviousComplaints', 'ComplaintController@getPreviousComplaints');
    Route::post('/user/complaint/export-data', 'ComplaintController@exportData')->name('complaint.exportData');

    //initial review
    Route::get('/user/complaint/review', 'ComplaintController@creview');
    Route::post('/user/complaint/review', 'ComplaintController@review');
    Route::get('user/complaint/disapprove', 'ComplaintController@disapprove');
    Route::post('user/complaint/disapproving', 'ComplaintController@disapproving')->name('complaintdissapprove');
    Route::get('/user/complaint/resubmit', 'ComplaintController@resubmit');
    Route::post('/user/complaint/resubmit', 'ComplaintController@resubmitcomplaint');
    //Actionstatus
    Route::get('/user/complaint/hundred', 'ComplaintController@hundred');
    Route::get('/user/complaint/five', 'ComplaintController@five');
    Route::get('/user/complaint/two', 'ComplaintController@two');
    Route::get('/user/complaint/zero', 'ComplaintController@zero');

    Route::get('/user/complaint/proposeaction', 'ComplaintController@action');
    Route::post('user/complaint/displayrootcorrectiveajax', 'ComplaintController@displayrootcorrectiveajax')->name('complaint.displayrootcorrectiveajax');
    Route::post('/user/complaint/proposeaction', 'ComplaintController@proposeaction');

    Route::get('/user/complaint/editproposeaction', 'ComplaintController@edit');
    Route::post('/user/complaint/editproposeaction', 'ComplaintController@editproposeaction');

    //Secondary review(Review Status)
    Route::get('/user/complaint/reviewaction', 'ComplaintController@reviewaction');
    Route::post('/user/complaint/reviewok', 'ComplaintController@reviewok');
    Route::get('/user/complaint/reviewnotok', 'ComplaintController@notok');
    Route::post('user/complaint/reviewnotok', 'ComplaintController@reviewnotok');
    //Submit investigation form
    Route::post('/user/complaint/submit-investigation', 'ComplaintController@submitInvestigationForm')->name('user.complaint.submit_investigation_form');
    //Closure review
    Route::get('/user/complaint/closure', 'ComplaintController@closure');
    Route::get('/user/complaint/changes/{id}/{status?}/{rid?}', 'ComplaintController@changes');
    Route::post('user/complaint/suggestchanges', 'ComplaintController@suggestchanges')->name('complaint.suggestchanges');
    Route::post('/user/complaint/closed', 'ComplaintController@closed');
    Route::get('/user/complaint/updateprogress/{id}', 'ComplaintController@updateProgress');
    Route::post('/user/complaint/updateprogresspost','ComplaintController@postUpdatePercentage');
    //------------register table columns activation starts(making table dynamic)-----------//
    Route::get('/user/complaint/register-table/active/{id}', 'ComplaintController@registertablecolumnactive')->name('complaint.register.table.column.activation');
    Route::get('/user/complaint/register-table/defaultview', 'ComplaintController@registertablecolumndefaultview')->name('complaint.register.table.column.defaultview');
    Route::get('/user/complaint/register-table/defaultviewProject', 'ComplaintController@registertablecolumndefaultviewProject')->name('complaint.register.table.column.defaultviewProject');
    Route::post('/user/complaint/register-table/removecolumn','ComplaintController@removecolumn')->name('complaint.register.table.column.removecolumn');
    Route::post('/user/complaint/register-table/update-position','ComplaintController@updatePosition')->name('complaint.register.table.column.updateposition');
    //------------ends register table columns activation-----------//
    //------------closed complaint table columns activation starts(making table dynamic)-----------//
    Route::get('/user/complaint/closed-table/active/{id}', [App\Http\Controllers\ComplaintController::class,'closedcomplainttablecolumnactive'])->name('complaint.closed.table.column.activation');
    Route::get('/user/complaint/closed-table/defaultview', [App\Http\Controllers\ComplaintController::class,'closedcomplainttablecolumndefaultview'])->name('complaint.closed.table.column.defaultview');
    Route::get('/user/complaint/closed-table/defaultviewProject', [App\Http\Controllers\ComplaintController::class,'closedcomplainttablecolumndefaultviewProject'])->name('complaint.closed.table.column.defaultviewProject');
    Route::post('/user/complaint/closed-table/removecolumn',[App\Http\Controllers\ComplaintController::class,'closedcomplaintremovecolumn'])->name('complaint.closed.table.column.removecolumn');
    Route::post('/user/complaint/closed-table/update-position',[App\Http\Controllers\ComplaintController::class,'closedcomplaintupdatePosition'])->name('complaint.closed.table.column.updateposition');
    //------------ends closed complaint table columns activation-----------//
    // ---------------------New Details Page Start----------------------//
    Route::get('/user/complaint/{id}/detail', 'ComplaintController@detail')->name('complaint.detail');
    Route::get('/user/complaint/{id}/detail-pdf', 'ComplaintController@exportPdf')->name('complaint.exportPdf');
    //----------------------New Details Page End------------------------//
    Route::get('/user/complaint/{id}/show', 'ComplaintController@show')->name('complaint.show');
    //change responsibility
    Route::get('/user/complaint/{id}/change-responsibilty', 'ComplaintController@changeResp')->name('complaint.changeresponsibility');
    Route::post('/user/complaint/changeRespRequest','ComplaintController@changeRespRequest');
    //Delete Complaint Attachments
    Route::post('/user/complaint/{id}/delete-issue','ComplaintController@deleteIssueAttachment');
    Route::post('/user/complaint/{id}/delete-action','ComplaintController@deleteActionAttachment');
    Route::post('/user/complaint/{id}/delete-complaint','ComplaintController@deleteComplaintAttachment');

    //analysis routes
    //ohs_analysis
    Route::get('/user/ohsrisk/analysis', 'OhsRiskController@analysis');
    Route::get('/user/compliance/companalysis', 'ComplianceController@analysis');
    Route::get('/user/actionsystem/analysis', 'AuditCatalogController@findingAnalysis');
    //Route::get('/user/audit/saveVal', 'ActionController@saveValues');
    //analysis
    Route::get('/user/internalaudit/analysis', 'AuditModuleController@analysis');
    // //filter analysis
    Route::any('/user/internalaudit/analysisfilter', 'InternalauditController@analysisfilter');

    Route::get("/user/enviaspects/analysis", 'EnviaspectsController@analysisshow');

    //maintenance module
    Route::get('/user/maintenancemgmt', 'MaintenanceController@total')->name('maintenance.total');
    //delete
    Route::get('user/maintenance/delete', 'MaintenanceController@delete')->name('deletemaintenance');
    //edit request
    Route::get('user/maintenance/editreq', 'MaintenanceController@editreq')->name('editmaintenance');
    Route::post('/user/maintenance/editrequest', 'MaintenanceController@editrequest');

    Route::get('/user/maintenance/pmfolder', 'MaintenanceController@pmfolder');
    Route::get('/user/maintenance/pmplan/{dept}', 'MaintenanceController@pmplan');
    Route::get('/user/maintenance/testfolder', 'MaintenanceController@testfolder');
    Route::get('/user/maintenance/testplan/{dept}', 'MaintenanceController@testplan');

    Route::get('/user/maintenance/addtotal', 'MaintenanceController@addtotal');
    Route::post('/user/maintenance/totalsubmit', 'MaintenanceController@insertt');
    Route::get('/user/maintenance/breakfolder', 'MaintenanceController@breakfolder');
    Route::get('/user/maintenance/break/{dept}', 'MaintenanceController@break');

    Route::get('user/maintenance/req', 'MaintenanceController@req')->name('maintenance');
    Route::post('/user/maintenance/mrequest', 'MaintenanceController@mrequest');

    Route::get('/user/maintenance/review', 'MaintenanceController@review');
    Route::post('/user/maintenance/hodreview', 'MaintenanceController@hodreview');

    //--HSE OBSERVATIONS SYSTEM

    Route::group(['prefix' => '/user/hseobservation', 'as' => 'hseobservation.'], function () {
        Route::post('/export/{format}', 'SafetyRegisterExportController@download')->where('format', 'pdf|excel|word|print')->defaults('module', 'hseobservation')->name('export');
        Route::get('/records/{id}', 'HseObservationController@detail')->where('id', '[0-9]+')->name('detail');
        Route::get('/attachments/{name}', 'HseObservationController@downloadAttachment')->name('attachment.download');
        Route::post('/records/{id}/action-draft', 'RiskAiController@hseActionDraft')->where('id', '[0-9]+')->name('action-draft');
        Route::post('/ai-review', 'RiskAiController@safetyRegisterReview')->defaults('module', 'hseobservation')->name('ai-review');
        Route::get('/issues/{type?}', 'HseObservationController@viewlist')->name('index');
        Route::get('/reopen/{id}', 'HseObservationController@reopen')->name('reopen');
        Route::post('/reopen', 'HseObservationController@reopenissue')->name('reopenissue');
        Route::get('/reviewstatus/{id}', 'HseObservationController@reviewstatus')->name('reviewstatus');
        Route::post('/reviewed_ok', 'HseObservationController@actionreviewed_ok')->name('approved');
        Route::get('/reviewed_notok', 'HseObservationController@notok_remarks')->name('notok_remarks');
        Route::post('/reviewed_notok', 'HseObservationController@notok_addremarks')->name('notok_addremarks');
        Route::get('/closure/{id}', 'HseObservationController@closure')->name('closure');
        Route::get('/changes', 'HseObservationController@changes')->name('changes');
        Route::post('/suggestchanges', 'HseObservationController@suggestchanges')->name('suggestchanges');
        Route::post('/records/{id}/close', 'HseObservationController@closed')->where('id', '[0-9]+')->name('close-record');
        Route::get('/closed', 'HseObservationController@closed')->name('closed');
        Route::get('/addissue', 'HseObservationController@addissue')->name('addissue');
        Route::post('/insert', 'HseObservationController@insertissue')->name('insertissue');
        Route::get('/openissue', 'HseObservationController@openissue')->name('openissue');
        Route::get('/editopen', 'HseObservationController@editopen')->name('editopen');
        Route::post('/updateopen', 'HseObservationController@updateopen')->name('updateopenissue');
        Route::get('/editrespondedissue', 'HseObservationController@editrespondedissue')->name('editrespondedissue');
        Route::post('/updaterespondedissue', 'HseObservationController@updaterespondedissue')->name('updaterespondedissue');
        Route::get('/closedissue', 'HseObservationController@closedissue')->name('closedissue');
        Route::get('/{id}/closedissue-detail', 'HseObservationController@showClosedIssueDetail')->name('show.closed.issue');
        Route::get('/analysis', 'HseObservationController@analysis')->name('analysis');
        Route::post('/analysis/review', 'HseObservationController@analysis')->middleware('throttle:8,1')->name('overview.review');
        Route::get('/hundred', 'HseObservationController@hundred')->name('hundred');
        Route::get('/five', 'HseObservationController@five')->name('five');
        Route::get('/two', 'HseObservationController@two')->name('two');
        Route::get('/zero', 'HseObservationController@zero')->name('zero');
        Route::get('/delete/{id}', 'HseObservationController@delete')->name('hsedeleteaction');
        Route::get('/editreq/{id}', 'HseObservationController@editreq')->name('hseeditaction');
        Route::post('/editrequest', 'HseObservationController@editrequest')->name('editrequest');
        Route::get('/editresp/{id}', 'HseObservationController@editresp')->name('editresp');
        Route::post('/submitresp', 'HseObservationController@submittresp')->name('submittresp');
        Route::get('/issues/{id}', 'HseObservationController@getListDetails');
        Route::get('/getIssueAttachment/{id}', 'HseObservationController@getIssueAttachment')->name('issue');
        Route::get('/getActionAttachment/{id}', 'HseObservationController@getActionAttachment')->name('action');
    });
    Route::post('user/hseobservation/displayrootcorrectiveajax', 'HseObservationController@displayrootcorrectiveajax')->name('hse.displayrootcorrectiveajax');


    //user route
    Route::get('/user/occupationhealth/register', 'OccupationalHealth@index')->name('employeehealthrecords');
    Route::get('/user/add/healthrecord/form', 'OccupationalHealth@addform');
    Route::post('/user/add/healthrecord', 'OccupationalHealth@addrecord')->name('addrecord');
    Route::get('/user/occupationhealth/injuryrecords', 'OccupationalHealth@showinjuryhistory');
    //Route::get('/user/add/injuryrecord/form', 'OccupationalHealth@injuryform');
    Route::get('/user/employee/health/addinjury/{empnum}', 'OccupationalHealth@addinjuryform')->name('viewinjuryform');
    Route::post('/user/occupationhealth/add/injuryrecords', 'OccupationalHealth@addinjuryrecord')->name('addinjuryrecord');
    Route::get('/user/occupationhealth/illnessrecords', 'OccupationalHealth@illnessrecord')->name('illnessrecord');
    //Route::get('/user/add/illnessrecord/form', 'OccupationalHealth@addillnessrecord')->name('addillnessrecord');
    Route::get('/user/employee/health/addillness/{empnum}', 'OccupationalHealth@addillnessform');
    Route::post('/user/add/illnessrecord/', 'OccupationalHealth@addillnessrecordconf')->name('addillnessrecordconf');
    Route::get('/user/update/injuryrecord/{id}', 'OccupationalHealth@updateinjuryrecord');
    Route::post('/user/update/injuryrecord', 'OccupationalHealth@updateconfinjuryrecord')->name('updateinjuryrecord');
    Route::get('/user/update/illnessrecord/{id}', 'OccupationalHealth@updateillnessrecord');
    Route::post('/user/update/inllnessrecord', 'OccupationalHealth@updateconfillnessrecord')->name('updateillnessrecord');
    Route::get('/user/employee/health/history/{id}', 'OccupationalHealth@emphealthhistory')->name('emphealthhistory');
    Route::get('/user/employee/health/record/update/{id}', 'OccupationalHealth@emphealthrecordupdate')->name('emphealthrecordupdate');
    Route::post('/user/employee/health/record/update', 'OccupationalHealth@emphealthrecordupdateconf')->name('emphealthrecordupdateconf');
    Route::get('/user/occupationhealth/healthrecord/delete', 'OccupationalHealth@delete')->name('deletehealthrecord');
    Route::get('/user/occupationhealth/employee/injuryrecord/delete', 'OccupationalHealth@injurydelete')->name('deleteemplyinjury');
    Route::get('/user/occupationhealth/employee/illnessrecord/delete', 'OccupationalHealth@illnessdelete')->name('deleteemplyillness');
    Route::get('/user/occupationhealth/analysis', 'OccupationalHealth@analysis');
    Route::post('/user/occupationhealth/selectinjurytype', 'OccupationalHealth@selectinjurytype')->name('selectinjurytype');
    Route::post('/user/occupationhealth/selectillnesstype', 'OccupationalHealth@selectillnesstype')->name('selectillnesstype');
    Route::get('/user/occupationhealth/othercases', 'OccupationalHealth@othercases')->name('healthothercases');
    Route::get('/user/occupationhealth/addotherinjuryillness', 'OccupationalHealth@addotherinjuryillness');
    Route::post('/user/occupationhealth/addotherinjuryrecords', 'OccupationalHealth@addotherinjuryrecords')->name('addotherinjuryrecords');
    Route::post('/user/occupationhealth/addotherillnessrecords', 'OccupationalHealth@addotherillnessrecords')->name('addotherillnessrecords');
    Route::get('/user/occupationhealth/update/otherinjuryrecord/{id}', 'OccupationalHealth@updateotherinjuryrecord');
    Route::post('/user/occupationhealth/update/otherinjuryrecord', 'OccupationalHealth@updateconfirmotherinjuryrecord')->name('updateotherinjuryrecords');
    Route::get('/user/occupationhealth/update/otherillnessrecord/{id}', 'OccupationalHealth@updateotherillnessrecord');
    Route::post('/user/occupationhealth/update/otherillnessrecord', 'OccupationalHealth@updateconfirmotherillnessrecord')->name('updateotherillnessrecords');
    Route::get('/user/occupationhealth/employee/othercasesrecord/delete', 'OccupationalHealth@deleteothercasesrecord')->name('deleteothercasesrecord');

    //Near Miss
    Route::group(['prefix' => '/user/nearmiss', 'as' => 'nearmiss.'], function () {
        Route::post('/export/{format}', 'SafetyRegisterExportController@download')->where('format', 'pdf|excel|word|print')->defaults('module', 'nearmiss')->name('export');
        Route::get('/records/{id}', 'NearmissController@detail')->where('id', '[0-9]+')->name('detail');
        Route::post('/ai-review', 'RiskAiController@safetyRegisterReview')->defaults('module', 'nearmiss')->name('ai-review');
        //Route::get('/test', 'NearmissController@test')->name('test');
        Route::post('/ajax-get-info', 'NearmissController@ajaxForgivingDepartmentAndPosition')->name('ajax_get_info');
        //Route::get('/viewactivity-change', 'NearmissController@viewActivityDateChanges');
        Route::get('/addissue', 'NearmissController@addissue')->name('addissue');
        Route::post('/insert', 'NearmissController@insertissue')->name('insertissue');
        Route::get('/reopen/{id}', 'NearmissController@reopen')->name('reopen');
        Route::post('/reopen', 'NearmissController@reopenissue')->name('reopen_post');
        Route::get('/reviewstatus/{id}', 'NearmissController@reviewstatus')->name('reviewstatus');
        Route::get('/initial-review/{id}', 'NearmissController@intialReview')->name('intialreview');
        Route::post('/initial_reviewed_ok', 'NearmissController@initialreviewed_ok');
        Route::get('/initial_reviewed_notok/{id}', 'NearmissController@notok_initial_remarks');
        Route::post('/initial_reviewed_notok', 'NearmissController@notok_initial_addremarks')->name('initial_reviewed_notok');
        Route::post('/reviewed_ok', 'NearmissController@actionreviewed_ok')->name('approved');
        Route::get('/reviewed_notok/{id}', 'NearmissController@notok_remarks')->name('not_ok_remarks');
        Route::post('/reviewed_notok', 'NearmissController@notok_addremarks')->name('not_ok_add_remarks');
        Route::get('/closure/{id}', 'NearmissController@closure')->name('closure');
        Route::get('/changes/{id}', 'NearmissController@changes')->name('changes');
        Route::post('/suggestchanges', 'NearmissController@suggestchanges')->name('suggest');
        Route::get('/closed/{id}', 'NearmissController@closed')->name('closed');
        Route::get('/openissue', 'NearmissController@openissue')->name('openissue');
        Route::get('/editopen/{id}', 'NearmissController@editopen')->name('editopen');
        Route::post('/displayrootcorrectiveajax', 'NearmissController@displayrootcorrectiveajax')->name('displayrootcorrectiveajax');
        Route::post('/updateopen', 'NearmissController@updateopen')->name('updateopenissue');
        Route::get('/editrespondedissue/{id}', 'NearmissController@editrespondedissue')->name('editrespondedissue');
        Route::post('/updaterespondedissue', 'NearmissController@updaterespondedissue')->name('updaterespondedissue');
        Route::get('/closedissue', 'NearmissController@closedissue')->name('closedissue');
        Route::get('/analysis', 'NearmissController@analysis')->name('analysis');
        Route::post('/analysis/review', 'NearmissController@analysis')->middleware('throttle:8,1')->name('overview.review');
        Route::post('/ajaxanalysis', 'NearmissController@ajaxAnalysis')->name('ajax_analysis');
        Route::get('/hundred/{id}', 'NearmissController@hundred')->name('hundred');
        Route::get('/five/{id}', 'NearmissController@five')->name('five');
        Route::get('/two/{id}', 'NearmissController@two')->name('two');
        Route::get('/zero/{id}', 'NearmissController@zero')->name('zero');
        Route::get('/delete/{id}', 'NearmissController@delete')->name('delete');
        Route::get('/editreq/{id}', 'NearmissController@editreq')->name('edit')->middleware('can:edit-nearmiss');
        Route::post('/editrequest', 'NearmissController@editrequest')->name('editrequest_post')->middleware('can:edit-nearmiss');
        Route::get('/editresp/{id}', 'NearmissController@editresp')->name('editresp');
        Route::post('/submitresp', 'NearmissController@submittresp')->name('submitresp');
        Route::get('/{type?}', 'NearmissController@viewlist')->name('index');
    });
    Route::get('/auditmgmt/{id}', 'ActionController@getListDetails');
    //Route::get('/getIssueAttachment/{id}', 'ActionController@getIssueAttachment');
    Route::post('/actionAttachment/{id}', 'ActionController@actionAttachment')->name('saveActionAttachment');
    Route::post('/correctiveActionAttachment/{id}', 'CorrectiveController@correctiveActionAttachment')->name('corrective.saveActionAttachment');
    Route::post('/HseActionAttachment/{id}', 'HseObservationController@hseActionAttachment')->name('hse.saveActionAttachment');
    Route::post('/NearmissActionAttachment/{id}', 'NearmissController@nearmissActionAttachment')->name('nearmiss.saveActionAttachment');
    Route::post('/ComplaintActionAttachment/{id}', 'ComplaintController@complaintActionAttachment')->name('complaint.saveActionAttachment');
    //Route::get('/getActionAttachment/{id}', 'ActionController@getActionAttachment');
    //Route::get('/audit-change', 'ActionController@saveValuesOfAudit');

    Route::group(['prefix' => '/user/location', 'as' => 'location.'], function () {

        Route::get('/ajaxDepartment/{id}', 'LocationController@getLocationsOfADepartment')->name('department');
        Route::get('/ajaxDivision/{id}', 'LocationController@getLocationsOfADivision')->name('division');
    });

    Route::group(['prefix' => '/user/division', 'as' => 'division.'], function () {

        Route::get('/ajaxLocation/{id}', 'DivisionController@getDivisionOfALocation')->name('location');
    });

    Route::group(['prefix' => '/user/ohsriskowners', 'as' => 'ohsriskowner.'], function () {

        Route::post('/ajaxChangeOhsriskowners', 'OhsRiskownerController@ajaxChangeRiskOwners')->name('change');
    });

    Route::group(['prefix' => '/countries', 'as' => 'country.'], function () {
        Route::get('/ajaxStates/{id}', 'CountryController@getState')->name('states');
    });

    //Customer satisfaction module (user panel)
    Route::get('/user/customermgmt', 'CustomerSatisfactionController@register')->name('customer.register');
    Route::group(['prefix' => '/user/customer', 'as' => 'customer.'], function () {
        Route::get('showQstn/{id}/{type?}', 'CustomerSatisfactionController@showQuestions')->name('showQstn');
        Route::get('history/{id}', 'CustomerSatisfactionController@history')->name('history');
        Route::get('survey-attachment/{id}/{type}/{field}/{index}', 'CustomerSatisfactionController@surveyAttachment')->where(['id' => '[0-9]+', 'field' => '[0-9]+', 'index' => '[0-9]+'])->name('survey-attachment');
        Route::get('history/{id}/{response}/attachment/{field}/{index}', 'CustomerSatisfactionController@historyAttachment')->where(['id' => '[0-9]+', 'response' => '[0-9]+', 'field' => '[0-9]+', 'index' => '[0-9]+'])->name('history-attachment');
        Route::get('analysis', 'CustomerSatisfactionController@analysis')->name('analysis');
        Route::post('ajaxEvaluation', 'CustomerSatisfactionController@ajaxEvaluation')->name('ajax_evaluation');
        Route::get('ajax-get-customer', 'CustomerSatisfactionController@ajaxGetCustomerDetails')->name('ajax_get_customer_details');
        Route::post('ajax-short-url', 'CustomerSatisfactionController@ajaxShortUrl')->name('ajax_short_url');
        Route::post('ajax-send-mail', 'CustomerSatisfactionController@ajaxSendMail')->name('ajax_send_mail');
        Route::get('import-template', 'CustomerSatisfactionController@importTemplate')->name('import_template');
        Route::post('excel-upload', 'CustomerSatisfactionController@excelUpload')->name('excel_upload');
    });

    Route::group(['prefix' => '/config', 'as' => 'config.'], function () {
        Route::post('edit', 'ConfigController@editProductName')->name('customer.editName');
    });

    Route::group(['prefix' => '/user/elearning', 'as' => 'elearning.'], function () {
        Route::get('assigned-learning', 'CourseDeliveryController@index')->name('micro.assigned');
        Route::get('due-lesson', 'CourseDeliveryController@due')->name('micro.due');
        Route::post('assignments/{id}/snooze', 'CourseDeliveryController@snooze')->name('micro.snooze');
        Route::get('course/{id}/delivery', 'CourseDeliveryController@manage')->name('delivery.manage');
        Route::post('course/{id}/delivery', 'CourseDeliveryController@assign')->name('delivery.assign');
        Route::delete('course/{id}/delivery/{assignment}', 'CourseDeliveryController@remove')->name('delivery.remove');
        Route::post('topic/{id}/h5p', 'CourseDeliveryController@saveActivity')->name('delivery.h5p');
        Route::get('my-learning', 'MicrolearningController@index')->name('micro.index');
        Route::get('micro-starters/{slug}', 'MicrolearningController@preview')->where('slug', 'iso-[0-9]+')->name('micro.preview');
        Route::get('micro-lessons/{id}', 'MicrolearningController@show')->where('id', '[0-9]+')->name('micro.show');
        Route::post('micro-lessons/{id}/bookmark', 'MicrolearningController@bookmark')->where('id', '[0-9]+')->name('micro.bookmark');
        Route::post('micro-lessons/{id}/answer', 'MicrolearningController@answer')->where('id', '[0-9]+')->name('micro.answer');
        Route::get('micro-author', 'MicrolearningController@author')->name('micro.author');
        Route::get('micro-author/edit/{id?}', 'MicrolearningController@edit')->where('id', '[0-9]+')->name('micro.edit');
        Route::post('micro-author/save/{id?}', 'MicrolearningController@save')->where('id', '[0-9]+')->name('micro.save');
        Route::post('micro-author/{id}/publish', 'MicrolearningController@publish')->where('id', '[0-9]+')->name('micro.publish');
        Route::get('courses', 'ElearningController@courses')->name('courses');
        Route::get('course/{id}', 'ElearningController@course')->name('course');
        Route::get('publish/{id}', 'ElearningController@publishCourse')->name('publish');
        Route::get('unpublish/{id}', 'ElearningController@unpublishCourse')->name('unpublish');
        Route::post('course', 'ElearningController@addCourse')->name('add_course');
        Route::get('delete/{id}', 'ElearningController@deleteCourse')->name('delete_course');
        Route::post('update', 'ElearningController@updateCourse')->name('update_course');
        Route::get('add-content/{id}', 'ElearningController@addContent')->name('add_content');
        Route::post('insert-content', 'ElearningController@insertContent')->name('insert_content');
        Route::get('rich-text/{id}', 'ElearningController@showRichText')->name('rich_text');
        Route::get('delete-content/{id}', 'ElearningController@deleteCourseContent')->name('delete_course_content');
        Route::get('delete-heading/{id}', 'ElearningController@deleteCourseHeading')->name('delete_course_heading');
        Route::post('update-heading', 'ElearningController@updateCourseHeading')->name('update_course_heading');
        Route::post('update-content', 'ElearningController@updateCourseContent')->name('update_course_content');
        Route::post('update-content-rich-text', 'ElearningController@updateContentRichText')->name('update_conent_rich_text');
        Route::get('add-like/{id}','ElearningController@addLike')->name('add_like');
        Route::post('mark-as-completed/{id}', 'ElearningController@markReadingAsCompleted')->name('mark_reading_as_completed');
        Route::post('review', 'ElearningController@addReview')->name('review');
    });

    Route::group(['prefix' => '/user/comment', 'as' => 'comment.'], function () {
        Route::post('add', 'CommentController@store')->name('store');
        Route::get('delete/{id}', 'CommentController@destroy')->name('destroy');
        Route::get('delete-reply/{id}', 'CommentController@deleteReply')->name('delete_reply');
    });
});
//***************************************************  Module Routes Lists - END ****************************************************************************************************************** */

Route::post('/admin/standards/catalogue', 'StandardsRegisterController@importCatalogue')->name('admin.standards.catalogue');
Route::post('/admin/standards/applicability/save', 'StandardsRegisterController@saveApplicability')->name('admin.standards.applicability.save');
Route::post('/admin/standards/applicability', 'StandardsRegisterController@updateApplicability')->name('admin.standards.applicability');
Route::post('/admin/standards/register', 'StandardsRegisterController@save')->name('admin.standards.save');

Route::get('/user/doc/standard-library', 'GovernanceDocumentationController@index')->name('doc.standard-library');
Route::post('/user/doc/standard-library/profile', 'OrganizationProfileController@save')->name('doc.standard-library.profile');
Route::post('/user/doc/standard-library/generate', 'GovernanceDocumentationController@generate')->name('doc.standard-library.generate');
Route::get('/user/standards/choices', 'StandardChoicesController@index')->name('standards.choices');

Route::get('/admin/organization/profile', 'OrganizationProfileController@index')->name('admin.organization-profile');
Route::post('/admin/organization/profile', 'OrganizationProfileController@save')->name('admin.organization-profile.save');
Route::get('/user/doc/samples/{key}', 'GovernanceDocumentationController@sample')->where('key','[a-z0-9-]+')->name('doc.sample');
Route::get('/user/doc/samples/{key}/export/{format}', 'GovernanceDocumentationController@sampleExport')->where('key','[a-z0-9-]+')->where('format','pdf|word|excel|print')->name('doc.sample.export');
Route::post('/user/doc/samples/trash', 'GovernanceDocumentationController@trash')->name('doc.sample.trash');
Route::post('/user/doc/samples/restore', 'GovernanceDocumentationController@restore')->name('doc.sample.restore');
Route::post('/user/doc/procedure-ai/suggest', 'GovernanceProcedureAiController@suggest')->name('doc.procedure-ai.suggest');
Route::post('/user/doc/procedure-ai/apply', 'GovernanceProcedureAiController@apply')->name('doc.procedure-ai.apply');

Route::post('/user/doc/content-import/{id}', 'DocumentContentImportController@upload')->where('id','[0-9]+')->name('doc.import.upload');
Route::post('/user/doc/content-import/change/{id}', 'DocumentContentImportController@changeDraft')->where('id','[0-9]+')->name('doc.import.change');
Route::get('/user/doc/content-import/review/{id}', 'DocumentContentImportController@review')->name('doc.import.review');
Route::post('/user/doc/content-import/apply/{id}', 'DocumentContentImportController@apply')->name('doc.import.apply');
Route::get('/user/doc/content-import/download/{id}', 'DocumentContentImportController@download')->name('doc.import.download');
Route::get('/user/doc/content-import/preview/{id}', 'DocumentContentImportController@preview')->name('doc.import.preview');

Route::get('/admin/energy-access','EnergyAdminController@index')->name('energy.admin');
Route::post('/admin/energy-access','EnergyAdminController@save')->name('energy.admin.save');

Route::post('/user/sidebar-preferences','SidebarPreferencesController@update')->name('sidebar.preferences');
Route::post('/user/sidebar-preferences/visit','SidebarPreferencesController@visit')->middleware('throttle:60,1')->name('sidebar.visit');
