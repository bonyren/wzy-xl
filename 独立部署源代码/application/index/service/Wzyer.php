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
namespace app\index\service;
use think\Log;
use think\Db;
use think\Debug;
use app\index\service\RequestContext;
use app\common\service\WException;
use app\common\service\Storage as StorageService;
use app\Defs;
use app\index\logic\License as LicenseLogic;

class Wzyer extends Base{
    protected function __construct(){
    }
	const API_URL_PREFIX = 'https://www.wzyer.com/index/Open_Api';
	protected function buildHeader(){
		$licenseData = LicenseLogic::I()->fetch();
		$headers = [
			'APP-ID:' . $licenseData['id'],
			'AUTH-KEY:' . $licenseData['auth_key'], 
			'Content-Type: application/x-www-form-urlencoded'
		];
		return $headers;
	} 
	public function bindAuthKey($authKey, $ip=''){
		$headers = $this->buildHeader();
		$postFields = http_build_query([
            'authKey'=>$authKey,
			'ip'=>$ip
        ]);
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/bindAuthKey.html", $headers, $postFields);
        if($jsonObj['code'] != 1){
			Log::error("bindAuthKey error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
		return $jsonObj['data'];
	}
	public function refreshAuthKey(){
		$headers = $this->buildHeader();
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/refreshAuthKey.html", $headers);
        if($jsonObj['code'] != 1){
			Log::error("refreshAuthKey error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
		return $jsonObj['data'];
	}
	public function unbindAuthKey(){
		$headers = $this->buildHeader();
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/unbindAuthKey.html", $headers);
        if($jsonObj['code'] != 1){
			Log::error("unbindAuthKey error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
		return;
	} 
    /**
     * 量表池
     *
     * @param  mixed $type
     * @return SUBJECT_TYPE_PSYCHOLOGY
     */
    public function apiSubjectList($type = Defs::SUBJECT_TYPE_PSYCHOLOGY, 
        $search=[], 
        $page=1, 
        $rows=DEFAULT_PAGE_ROWS, 
        $sort='', 
        $order=''){
		$headers = $this->buildHeader();
        $postFields = http_build_query([
            'type'=>$type,
            'search'=>$search,
            'page'=>$page,
            'rows'=>$rows,
            'sort'=>$sort,
            'order'=>$order
        ]);
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/subjectList.html", $headers, $postFields);
        if($jsonObj['code'] != 1){
			Log::error("apiSubjectList error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
        return $jsonObj['data'];
    }    
    /**
     * 量表
     *
     * @param  mixed $subjectId
     * @return void
     */
    public function apiSubject($subjectId){
		$headers = $this->buildHeader();
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/subject.html?subjectId=" . $subjectId, $headers);
        if($jsonObj['code'] != 1){
			Log::error("apiSubject error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
        return $jsonObj['data'];
    }
	public function apiSubjectReport($sn, $itemOptions){
		$headers = $this->buildHeader();
		$postFields = http_build_query([
            'sn'=>$sn,
            'itemOptions'=>json_encode($itemOptions),
        ]);
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/subjectReport.html", $headers, $postFields);
        if($jsonObj['code'] != 1){
			Log::error("apiSubjectReport error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
        return $jsonObj['data'];
    }
	public function apiFetchReportAlgo($number){
		$headers = $this->buildHeader();
		$postFields = http_build_query([
            'number'=>$number
        ]);
        $jsonObj = $this->_post(self::API_URL_PREFIX . "/fetchReportAlgo.html", $headers, $postFields);
        if($jsonObj['code'] != 1){
			Log::error("apiFetchReportAlgo error: " . $jsonObj['msg']);
            wexception($jsonObj['msg']);
        }
		//算法文件下载url
        return $jsonObj['data'];
	}
    protected function _get($url, $headers=[]){
		//setting the curl parameters.
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL,$url);
		curl_setopt($ch, CURLOPT_VERBOSE, TRUE);
		//turning off the server and peer verification.
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT , 120);
		curl_setopt($ch, CURLOPT_TIMEOUT, 120);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);	
		curl_setopt($ch, CURLOPT_FORBID_REUSE, FALSE);
		if($headers){
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		}
		Log::notice("_get url: " . $url . ", http header: " . json_encode($headers, JSON_UNESCAPED_UNICODE));
		$result = curl_exec($ch);
		if(!$result){
			$errCode = curl_errno($ch);
			$errMsg = curl_error($ch);
			curl_close($ch);
			Log::error("_get, failed to curl_exec, {$errCode}, {$errMsg}, url: " . $url);
            wexception("_get, failed to curl_exec, {$errCode}, {$errMsg}, url: " . $url);
		}
		Log::notice("_get url: " . $url . ", response result: " . $result);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		if($httpCode != '200'){
            Log::error("_get, http code {$httpCode}, {$result}, url: " . $url);
            wexception("_get, http code {$httpCode}, {$result}, url: " . $url);
		}
		$jsonObj = json_decode($result, true);
		if(!$jsonObj){
            Log::error("_get, failed to json_decode: " . $result . ", url: " . $url);
            wexception("_get, failed to json_decode: " . $result . ", url: " . $url);
		}
		return $jsonObj;
	}
	protected function _post($url, $headers=[], $postFields=''){
        $ch = curl_init();
		curl_setopt($ch, CURLOPT_URL,$url);
		curl_setopt($ch, CURLOPT_VERBOSE, TRUE);
		//turning off the server and peer verification.
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT , 120);
		curl_setopt($ch, CURLOPT_TIMEOUT, 120);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);	
		curl_setopt($ch, CURLOPT_FORBID_REUSE, FALSE);
		curl_setopt($ch, CURLOPT_POST, TRUE);
		if($headers){
			Log::notice("_post url: " . $url . ", http header: " . json_encode($headers, JSON_UNESCAPED_UNICODE));
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
		}
		if($postFields){
			curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
		}
		Log::notice("_post url: " . $url . ", http header: " . json_encode($headers, JSON_UNESCAPED_UNICODE) . ", post content: " . is_array($postFields)?json_encode($postFields, JSON_UNESCAPED_UNICODE):$postFields);
		$result = curl_exec($ch);   //拦截点
        if(!$result){
			$errCode = curl_errno($ch);
			$errMsg = curl_error($ch);
			curl_close($ch);
			Log::error("_post, failed to curl_exec, {$errCode}, {$errMsg}, url: " . $url);
            wexception("_post, failed to curl_exec, {$errCode}, {$errMsg}, url: " . $url);
		}
		Log::notice("_post url: " . $url . ", response result: " . $result);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		if($httpCode != '200'){
            Log::error("_post, http code {$httpCode}, {$result}, url: " . $url);
            wexception("_post, http code {$httpCode}, {$result}, url: " . $url);
		}
		$jsonObj = json_decode($result, true);
		if(!$jsonObj){
            Log::error("_post, failed to json_decode: " . $result . ", url: " . $url);
            wexception("_post, failed to json_decode: " . $result . ", url: " . $url);
		}
		return $jsonObj;
	}
}