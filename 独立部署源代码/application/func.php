<?php
// +----------------------------------------------------------------------
// | WZYCODING [ SIMPLE SOFTWARE IS THE BEST ]
// +----------------------------------------------------------------------
// | Copyright (c) 2018~2025 wzycoding All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( https://spdx.org/licenses/GPL-2.0.html )
// +----------------------------------------------------------------------
// | Author: wzycoding <wzycoding@qq.com>
// +----------------------------------------------------------------------
use think\Session;
use think\Db;
use think\Request;
use think\Env;
use app\Defs;
use think\Config;
use think\Log;
use app\index\service\EventLogs as EventLogsService;
use app\index\service\Messages as MessagesService;
use app\index\model\Setting as SettingModel;
use app\index\model\Base as BaseModel;
use app\common\service\WException;

function ajaxSuccess($msg = '操作成功', $data = '', $html = ''){
    if(empty($msg)){
        $msg = '操作成功';
    }
	return json([
		'code'=>1,
		'msg'=>$msg,
		'data'=>$data,
		'html'=>$html
	]);	
}
function ajaxError($msg = '操作失败', $data = '', $html = ''){
    if(empty($msg)){
        $msg = '操作失败';
    }
	return json([
		'code'=>0,
		'msg'=>$msg,
		'data'=>$data,
		'html'=>$html,
        //兼容datagrid load data
        'total'=>0,
        'rows'=>[]
	]);	
}
//it must return text/html content, so can't use ajaxSuccess
function uploadSuccess($msg = '', $data = [], $html = ''){
	exit(json_encode([
		'code'=>1,
		'msg'=>$msg,
		'data'=>$data,
		'html'=>$html
	]));
}
function uploadError($msg = '', $data = [], $html = ''){
	exit(json_encode([
		'code'=>0,
		'msg'=>$msg,
		'data'=>$data,
		'html'=>$html
	]));
}

function dict($key = '', $fileName = 'setting') {
    static $_dictFileCache  =   array();
    $file = APP_PATH . 'dict' . DS  . $fileName . '.php';
    if (!file_exists($file)){
        unset($_dictFileCache);
        return null;
    }
    if(!$key && !empty($_dictFileCache)) return $_dictFileCache;
    if($key && isset($_dictFileCache[$key])) return $_dictFileCache[$key];
    $data = require_once $file;
    $_dictFileCache = $data;
    return $key ? $data[$key] : $data;
}
function wexception($msg, $code = 0){
    throw new WException($msg, $code);
}

/**
 * 确保本地路径存在，不存在则创建
 *
 * @param string $path      要确保存在的路径（可以是目录路径，也可以是文件路径）
 * @param int    $mode      目录权限（八进制），默认 0755
 * @param bool   $isFile    是否将 $path 视为文件路径（true 时会创建其父目录）
 * @return bool             成功返回 true，失败返回 false
 * @throws InvalidArgumentException 当路径为空时抛出
 */
function ensurePathExists(string $path, int $mode = 0755, bool $isFile = false): bool
{
    // 基本校验
    if (trim($path) === '') {
        throw new InvalidArgumentException('路径不能为空');
    }

    // 规范化路径（处理 ~、相对路径中的 . 和 ..）
    $realPath = normalizePath($path);

    // 如果是文件路径，则目标是其父目录
    $targetDir = $isFile ? dirname($realPath) : $realPath;

    // 已存在且是目录，直接返回
    if (is_dir($targetDir)) {
        return true;
    }

    // 已存在但是个文件（且我们期望的是目录）
    if (file_exists($targetDir) && !is_dir($targetDir)) {
        // 情况1：用户其实想要确保某个文件存在，且路径本身已存在文件
        if ($isFile && is_file($realPath)) {
            return true;
        }
        // 情况2：路径冲突
        //trigger_error("路径冲突：{$targetDir} 已存在但不是目录", E_USER_WARNING);
        return false;
    }

    // 递归创建目录
    if (!@mkdir($targetDir, $mode, true) && !is_dir($targetDir)) {
        // 再次确认（并发情况下可能已被其他进程创建）
        if (is_dir($targetDir)) {
            return true;
        }
        /*
        $error = error_get_last();
        trigger_error(
            "无法创建目录 {$targetDir}: " . ($error['message'] ?? '未知错误'),
            E_USER_WARNING
        );*/
        return false;
    }

    return true;
}

/**
 * 规范化路径：展开 ~、处理相对路径、去除多余分隔符
 *
 * @param string $path
 * @return string
 */
function normalizePath(string $path): string
{
    // 展开 ~ 为用户主目录
    if ($path === '~' || strpos($path, '~/') === 0) {
        $home = getenv('HOME') ?: (getenv('USERPROFILE') ?: '');
        if ($home !== '') {
            $path = $home . substr($path, 1);
        }
    }

    // Windows 路径统一分隔符
    if (DIRECTORY_SEPARATOR === '\\') {
        $path = str_replace('/', '\\', $path);
    }

    // 绝对路径直接返回，相对路径转成绝对路径便于处理
    $isAbsolute = ($path[0] === '/' || preg_match('/^[A-Za-z]:\\\\/', $path));

    if (!$isAbsolute) {
        $path = getcwd() . DIRECTORY_SEPARATOR . $path;
    }

    // 处理 . 和 ..
    $parts = preg_split('#[\\\\/]+#', $path);
    $stack = [];
    foreach ($parts as $part) {
        if ($part === '' || $part === '.') {
            continue;
        }
        if ($part === '..') {
            array_pop($stack);
        } else {
            $stack[] = $part;
        }
    }

    // 重新组装
    if (DIRECTORY_SEPARATOR === '\\') {
        // Windows：保留盘符
        if (preg_match('/^[A-Za-z]:/', $path)) {
            $drive = array_shift($stack);
            return $drive . '\\' . implode('\\', $stack);
        }
        return implode('\\', $stack);
    }

    return '/' . implode('/', $stack);
}
/**获取系统设置
 * @param $field
 * @return mixed|null
 */
function systemSetting($field){
    $settingModel = new SettingModel();
    $value = $settingModel->getSetting($field);
    return $value;
}
function systemSettingSetTemp($field, $value){
    $settingModel = new SettingModel();
    $settingModel->setMemorySetting($field, $value);
}
/**记录事件
 * @param $content
 * @param int $severity
 */
function logEvent($content, $severity=EventLogsService::eSeverityInfo){
    EventLogsService::I()->logEvent($content, $severity);
}

/**管理員消息
 * @param $title
 * @param $content
 */
function adminMessage($title, $content){
    MessagesService::I()->sendAdminMessage($title, $content);
}
/*************************************************************************/
function convertUploadSaveName2FullUrl($saveName){
    $urlFilePath = str_replace(DS, '/' , $saveName);
    $url = UPLOAD_URL_ROOT . $urlFilePath;
    return $url;
}
function convertUploadSaveName2RelativeUrl($saveName){
    $urlFilePath = str_replace(DS, '/' , $saveName);
    $url = UPLOAD_FOLDER . '/' . $urlFilePath;
    return $url;
}
function convertUploadSaveName2AbsoluteUrl($saveName){
    $urlFilePath = str_replace(DS, '/' , $saveName);
    $url = SCRIPT_DIR . '/' . UPLOAD_FOLDER . '/' . $urlFilePath;
    return $url;
}
function convertUploadSaveName2DiskFullPath($saveName){
    $diskPath = UPLOAD_DIR . DS . $saveName;
    return $diskPath;
}
function convertUploadRelativeUrl2DiskFullPath($relativeUrl){
    $localRelativePath = str_replace('/', DS , $relativeUrl);
    return SITE_DIR . DIRECTORY_SEPARATOR . $localRelativePath;
}
function convertUploadAbsoluteUrl2DiskFullPath($absoluteUrl){
    $localRelativePath = str_replace('/', DS , $absoluteUrl);
    return SITE_DIR . $localRelativePath;
}
function convertUploadSaveNameThumbnail2DiskFullPath($saveName, $size=100){
    $basename = basename($saveName);
    $pos = strrpos($basename, '.');
    if($pos !== false){
        $basename = substr($basename, 0, $pos) . '_' . $size . substr($basename, $pos);
    }
    $thumbnailFolder = UPLOAD_DIR . DS . 'thumbnails';
    ensurePathExists($thumbnailFolder);
    $thumbnailPath = $thumbnailFolder . DS . $basename;
    return $thumbnailPath;
}
/**
 * 生成上传文件的完整url
 * @param $url
 */
function generateUploadFullUrl($url){
    if(empty($url)){
        return $url;
    }
    if(startsWith($url, SCHEMA)){
        return $url;
    }
    if(startsWith($url, '/')){
        return SITE_URL . $url;
    }
    return SITE_URL . '/' . $url;
}
function generateWzyerUploadFullUrl($url){
    if(empty($url)){
        return $url;
    }
    if(startsWith($url, 'http://') || startsWith($url, 'https://')){
        return $url;
    }
    if(startsWith($url, '/')){
        return 'https://www.wzyer.com' . $url;
    }
    return 'https://www.wzyer.com' . '/' . $url;
}
/*************************************************************************/
function getUnzipFullPath(){
    return BIN_DIR . DIRECTORY_SEPARATOR . 'unzip.exe';
}
function getMysqldumpFullPath(){
    return BIN_DIR . DIRECTORY_SEPARATOR . 'mysqldump.exe';
}
/*************************************************************************/
/*
function generateAppointOrderNo(){
	$prefix = 'YY';
	$rand = mt_rand(0,9999);
	$orderNo = $prefix . date('YmdHis') . str_pad($rand,4,'0',STR_PAD_LEFT);
	return $orderNo;
}*/
function generateSequenceNo($uid, $key, $prefix=''){
    /*
	if (Env::get('production')) {
		Db::execute("lock tables redis write");
	}
	$nowValue = Db::table('redis')->where(['key'=>$key])->value('value');
	if(empty($nowValue)){
		$nowValue = 0;
	}else{
		$nowValue = intval($nowValue);
	}
	if($nowValue == 0){
		Db::table('redis')->insert([
			'key' => $key,
			'value' => strval($nowValue + 1)
		]);
	}else {
		Db::table('redis')->where(['key' => $key])->setField('value', strval($nowValue + 1));
	}
	if (Env::get('production')) {
		Db::execute("unlock tables");
	}
	$order_no = $prefix . date('Y') . str_pad($nowValue,8,'0',STR_PAD_LEFT);*/
    $order_no = $prefix . date('ymdHis') . $uid;
   // $order_no = $prefix . date('dHis') . $uid;//enough unique
	return $order_no;
}
/*************************************************************************/
function generateUniqid(){
    if(version_compare(PHP_VERSION, '7.0.0') >= 0) {
        $id = bin2hex(random_bytes(16));
    }else{
        $id = md5(uniqid());
    }
    return $id;
}
function generateSubjectSn(){
    return 'M' . strtoupper(bin2hex(random_bytes(6)));
}
/**********************************************************************************************************************/
function createFormToken(){
    $token = generateUniqid();
    Session::set('form-token', $token);
    return $token;
}
function verifyFormToken($formToken){
    $token = Session::get('form-token');
    if($token && $token == $formToken){
        Session::set('form-token', '');
        return true;
    }else{
        return false;
    }
}
/****************************************************************************************/
function password($password, $encrypt='') {
    $pwd = array();
    $pwd['encrypt'] =  $encrypt ? $encrypt : \think\helper\Str::random(6);
    $pwd['password'] = md5(md5(trim($password)).$pwd['encrypt']);
    return $encrypt ? $pwd['password'] : $pwd;
}

/**日期过滤
 * @param $input
 * @return string
 */
function dateFilter($input){
    return $input;
}
function dateTimeFilter($input){
    return $input;
}
function dateDbConverter($input){
    if(empty($input)){
        return null;
    }
    return $input;
}
function dateTimeDbConverter($input){
    if(empty($input)){
        return null;
    }
    return $input;
}
/****************************************************************************************/
function tableExists($table) {
    $sql = "SHOW TABLES LIKE '" . $table . "'";
    $info = Db::query($sql);
    if (!empty($info)) {
        return true;
    } else {
        return false;
    }
}
function isWeixinVisit(){
    $userAgent = Request::instance()->header('user-agent');
    if (stripos($userAgent, 'MicroMessenger') !== false) {
        return true;
    } else {
        return false;
    }
}
function getWeekdayText($weekDay){
    $weekDays = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];
    if(isset($weekDays[$weekDay])){
        return $weekDays[$weekDay];
    }else{
        return '';
    }
}
function convertLineBreakToEscapeChars($str){
    return str_replace("'", "\'", str_replace("\n", "\\n", str_replace("\r\n", "\\r\\n", $str)));
}
function formatBoolean($val){
    if($val){
        return '<span class="badge badge-success">是</span>';
    }else{
        return '<span class="badge badge-warning">否</span>';
    }
}
function convertSubjectExpression($expression){
    $expression = str_replace('${TW}', '总分', $expression);
    $expression = str_replace('${AW}', '平均分', $expression);
    $expression = str_replace('${PIC}', '阳性项目数', $expression);
    $expression = str_replace('${NIC}', '阴性项目数', $expression);
    $expression = str_replace('${PAW}', '阳性平均分', $expression);
    $i = 0;
    while($i<=6){
        $expression = str_replace('${WD' . $i . '}', "分数{$i}项目数", $expression);
        $i++;
    }
    $expression = str_replace('&&', ' And ', $expression);
    $expression = str_replace('||', ' Or ', $expression);
    return $expression;
}
//appointTime 09:00-09:15,09:15-09:30,09:30-09:45
function convertAppointTimesToShow($appointTime){
    $appointTimeSections = explode('-', $appointTime);
    $appointTimeShow = $appointTimeSections[0] . '-' . $appointTimeSections[count($appointTimeSections)-1];
    return $appointTimeShow;
}
function formatTimes($times, $decimals=2){
	if(empty($times)){
		return '0';
	}
	$k = 10000;
	$dm = $decimals<0?0:$decimals;
	$sizes = ['', '万', '亿'];
	$i = floor(log($times)/log($k));
	return round($times / pow($k, $i), $dm) . ' ' . $sizes[$i];
}
function generateMpAutoLoginParams($uid){
    $timestamp = time();
    return [
        'auto_login_uid'=>$uid,
        'auto_login_sign'=>md5($uid . '_' . $timestamp . '_' . Defs::INTERNAL_PRIVILEGE_TOKEN),
        'auto_login_timestamp'=>$timestamp
    ];
}
function checkMpAutoLoginSign($uid, $timestamp, $sign){
    return md5($uid . '_' . $timestamp . '_' . Defs::INTERNAL_PRIVILEGE_TOKEN) == $sign;
}

function wxPaySetting(){
    //微信支付商户号
    $mchId = systemSetting('WX_PAYMENT_MCH_ID');
    //APIv2密钥
    $key = systemSetting('WX_PAYMENT_KEY');
    //API证书, 独立存放
    $certPath = ROOT_PATH.'conf'.DS.'wxpay'.DS."{$mchId}_cert.pem";
    $keyPath = ROOT_PATH.'conf'.DS.'wxpay'.DS."{$mchId}_key.pem";
    if(!file_exists($certPath)){
        $certPath = '';
    }
    if(!file_exists($keyPath)){
        $keyPath = '';
    }
    Config::set([
        'wx'=>[
            'official_account'=>array_merge(config('wx.official_account'), [
                'app_id'=>systemSetting('WX_OFFICE_ACCOUNT_APP_ID'),
                'secret'=>systemSetting('WX_OFFICE_ACCOUNT_APP_SECRET'),
                'token'=>systemSetting('WX_OFFICE_ACCOUNT_SERVER_TOKEN'),
            ]),
            'payment'=>array_merge(config('wx.payment'), [
                'mch_id'=>$mchId,
                'key'=>$key,
                'cert_path'=>$certPath,
                'key_path'=>$keyPath
            ]),
            'mini_program'=>array_merge(config('wx.mini_program'), [
                'app_id'=>systemSetting('WX_MINI_PROGRAM_APP_ID'),
                'secret'=>systemSetting('WX_MINI_PROGRAM_APP_SECRET')
            ])
        ]
    ]);
    Log::notice("wxPaySetting: " . var_export(Config::get('wx.payment'), true));
}
function generateThumbnailUrl($uploadUrl, $size=100, $emptyUrl=''){
    if(empty($uploadUrl)){
        if($emptyUrl){
            return $emptyUrl;
        }
        //return \app\Defs::DEFAULT_IMG_DATA_URL;
        return '/static/img/no-image.png';
        //return '/static/img/dot.png';
    }
    //gif不处理
    if(endsWith(strtolower($uploadUrl), '.gif')){
        return $uploadUrl;
    }
    return url('index/Attachments/thumbnailUploadImage', ['absoluteUrl'=>$uploadUrl, 'size'=>$size]);
}
function checkInstalled(){
    return file_exists(ROOT_PATH . "local" . DS . "database.php");
}