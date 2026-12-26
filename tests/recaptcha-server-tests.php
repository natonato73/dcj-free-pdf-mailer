<?php
// Isolated unit harness for the actual helper. All secrets/tokens are synthetic.
define('ABSPATH', __DIR__);
class WP_Error {}
$GLOBALS['mock_response'] = null;
function sanitize_text_field($v){return trim((string)$v);} function sanitize_key($v){return preg_replace("/[^a-z0-9_\\-]/", "", strtolower((string)$v));} function wp_unslash($v){return $v;}
function wp_remote_post($url,$args){return $GLOBALS['mock_response'];}
function is_wp_error($v){return $v instanceof WP_Error;}
function wp_remote_retrieve_body($v){return $v['body'] ?? '';}
$log = tempnam(sys_get_temp_dir(), 'dcj-recaptcha-test-'); @unlink($log); ini_set('error_log',$log);
require __DIR__ . '/../includes/class-dcj-fpm-recaptcha.php';
$settings=['recaptcha_enabled'=>true,'recaptcha_site_key'=>'fake-site-key','recaptcha_secret_key'=>'fake-secret','recaptcha_threshold'=>0.5];
function check_case($name,$post,$response,$expected){$GLOBALS['mock_response']=$response; $_POST=$post; $got=DCJ_FPM_Recaptcha::verify_submission($GLOBALS['settings']); if($got!==$expected)throw new RuntimeException($name.' unexpected result');}
$GLOBALS['settings']=$settings;
check_case('success',['dcj_recaptcha_token'=>'synthetic-token'],['body'=>json_encode(['success'=>true,'score'=>0.7,'action'=>'dcj_free_pdf_submit'])],true);
check_case('missing token',[],['body'=>''],false);
check_case('transport error',['dcj_recaptcha_token'=>'synthetic-token'],new WP_Error(),false);
check_case('invalid response',['dcj_recaptcha_token'=>'synthetic-token'],['body'=>'not-json'],false);
check_case('remote reject',['dcj_recaptcha_token'=>'synthetic-token'],['body'=>json_encode(['success'=>false])],false);
check_case('low score',['dcj_recaptcha_token'=>'synthetic-token'],['body'=>json_encode(['success'=>true,'score'=>0.49,'action'=>'dcj_free_pdf_submit'])],false);
check_case('action mismatch',['dcj_recaptcha_token'=>'synthetic-token'],['body'=>json_encode(['success'=>true,'score'=>0.9,'action'=>'other'])],false);
$contents=file_get_contents($log); $expected=['missing_token','request_error','invalid_response','remote_rejected','low_score','action_mismatch'];
foreach($expected as $category){if(substr_count($contents,'[DCJ_FPM_RECAPTCHA] '.$category)!==1)throw new RuntimeException('missing/duplicate category '.$category);}
if(strpos($contents,'synthetic-token')!==false||strpos($contents,'fake-secret')!==false)throw new RuntimeException('sensitive test value logged');
echo json_encode(['server_success'=>'PASS','rejection_categories'=>'PASS','threshold_and_action_enforced'=>'PASS','no_token_or_secret_in_log'=>'PASS']).PHP_EOL;
