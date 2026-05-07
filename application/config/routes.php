<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Default Route
|--------------------------------------------------------------------------
*/
$route['default_controller'] = 'auth/login';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/
$route['login'] = 'auth/login';
$route['logout'] = 'auth/logout';
$route['register'] = 'auth/register';

$route['forgot-password'] = 'auth/forgot_password';
$route['reset-password'] = 'auth/reset_password';

$route['verify-email'] = 'auth/verify';
$route['auth/verify'] = 'auth/verify';

$route['dashboard'] = 'auth/dashboard';

/*
|--------------------------------------------------------------------------
| Alumni Profile Routes
|--------------------------------------------------------------------------
*/
$route['profile'] = 'profile/index';
$route['profile/index'] = 'profile/index';

/*
| Basic profile update
| Both routes are kept so old forms and new forms work.
*/
$route['profile/update-basic'] = 'profile/update_basic';
$route['profile/update_basic'] = 'profile/update_basic';

$route['profile/degrees/add'] = 'profile/add_degree';
$route['profile/degrees/edit/(:num)'] = 'profile/edit_degree/$1';
$route['profile/degrees/delete/(:num)'] = 'profile/delete_degree/$1';

$route['profile/certifications/add'] = 'profile/add_certification';
$route['profile/certifications/edit/(:num)'] = 'profile/edit_certification/$1';
$route['profile/certifications/delete/(:num)'] = 'profile/delete_certification/$1';

$route['profile/licences/add'] = 'profile/add_licence';
$route['profile/licences/edit/(:num)'] = 'profile/edit_licence/$1';
$route['profile/licences/delete/(:num)'] = 'profile/delete_licence/$1';

$route['profile/courses/add'] = 'profile/add_course';
$route['profile/courses/edit/(:num)'] = 'profile/edit_course/$1';
$route['profile/courses/delete/(:num)'] = 'profile/delete_course/$1';

$route['profile/employment/add'] = 'profile/add_employment';
$route['profile/employment/edit/(:num)'] = 'profile/edit_employment/$1';
$route['profile/employment/delete/(:num)'] = 'profile/delete_employment/$1';

/*
|--------------------------------------------------------------------------
| Bidding Routes
|--------------------------------------------------------------------------
*/
$route['bidding'] = 'bidding/index';
$route['bidding/index'] = 'bidding/index';
$route['bidding/submit'] = 'bidding/submit_bid';
$route['bidding/my-status'] = 'bidding/my_bid_status';
$route['bidding/history'] = 'bidding/history';

/*
| Public web page showing today's featured alumnus.
| This is not the same as the bearer-token API route.
*/
$route['featured-today'] = 'bidding/featured_today';

/*
|--------------------------------------------------------------------------
| Developer API Key Management Routes
|--------------------------------------------------------------------------
*/
$route['developer'] = 'developer/index';
$route['developer/index'] = 'developer/index';
$route['developer/generate'] = 'developer/generate';
$route['developer/revoke/(:num)'] = 'developer/revoke/$1';

/*
|--------------------------------------------------------------------------
| API Documentation Routes
|--------------------------------------------------------------------------
*/
$route['api-docs'] = 'api/docs';
$route['api/docs'] = 'api/docs';

/*
|--------------------------------------------------------------------------
| Public API Routes
|--------------------------------------------------------------------------
| These routes should be protected by scoped bearer API keys.
|
| Permissions:
| - read:alumni_of_day => /api/featured-today
| - read:alumni        => /api/alumni
| - read:analytics     => /api/analytics/*
|--------------------------------------------------------------------------
*/

/*
| API health check.
| Useful for testing whether the API controller is reachable.
*/
$route['api/health'] = 'api/health';

/*
| Alumni of the Day API
*/
$route['api/featured-today'] = 'api/featured_today';
$route['api/alumni-of-the-day'] = 'api/alumni_of_the_day';
$route['api/alumni_of_the_day'] = 'api/alumni_of_the_day';

/*
| Alumni list API
*/
$route['api/alumni'] = 'api/alumni';

/*
| Analytics API
*/
$route['api/analytics/filters'] = 'api/analytics_filters';
$route['api/analytics/summary'] = 'api/analytics_summary';
$route['api/analytics/full'] = 'api/analytics_full';

$route['api/analytics/industry-distribution'] = 'api/analytics_industry_distribution';
$route['api/analytics/graduation-years'] = 'api/analytics_graduation_years';
$route['api/analytics/job-titles'] = 'api/analytics_job_titles';
$route['api/analytics/top-employers'] = 'api/analytics_top_employers';
$route['api/analytics/geographic-distribution'] = 'api/analytics_geographic_distribution';
$route['api/analytics/certification-trends'] = 'api/analytics_certification_trends';
$route['api/analytics/course-trends'] = 'api/analytics_course_trends';
$route['api/analytics/skills-gap'] = 'api/analytics_skills_gap';
$route['api/analytics/top-certifications'] = 'api/analytics_top_certifications';
$route['api/analytics/top-courses'] = 'api/analytics_top_courses';

/*
|--------------------------------------------------------------------------
| Analytics Web Dashboard Routes
|--------------------------------------------------------------------------
*/
$route['analytics'] = 'analytics/dashboard';
$route['analytics/dashboard'] = 'analytics/dashboard';
$route['analytics/alumni'] = 'analytics/alumni';
$route['analytics/reports'] = 'analytics/reports';

/*
| Export and report routes
*/
$route['analytics/export-csv'] = 'analytics/export_csv';
$route['analytics/export-summary-csv'] = 'analytics/export_summary_csv';
$route['analytics/export-pdf'] = 'analytics/export_pdf';

/*
| Chart data route used by dashboard JavaScript
*/
$route['analytics/chart-data'] = 'analytics/chart_data';

/*
| Filter preset routes for CW2 report improvement
*/
$route['analytics/save-preset'] = 'analytics/save_preset';
$route['analytics/delete-preset/(:num)'] = 'analytics/delete_preset/$1';

/*
|--------------------------------------------------------------------------
| Cron Routes
|--------------------------------------------------------------------------
| Configure your server cron job to call this route daily.
*/
$route['cron/resolve-winner'] = 'bidding/cron_resolve_winner';