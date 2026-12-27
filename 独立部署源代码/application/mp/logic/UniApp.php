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

namespace app\mp\logic;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use app\index\logic\Defs as IndexDefs;
use app\mp\service\Subjects;
use app\Defs;
use app\index\logic\Subject as SubjectLogic;
use EasyWeChat\Factory;
use app\index\service\EventLogs as EventLogsService;

class UniApp extends Base
{
    /**
     * @param $code
     * @return \think\response\Json
     * @throws \think\Exception
     */
    public function login($channel, $code=''){
        if($channel == 'BAIDU'){
            //百度
            $loginResult = $this->_loginBaidu($code);
            $openid = $loginResult['openid'];
            $sessionKey = $loginResult['session_key'];

        }else if($channel == 'WEIXIN'){
            //微信
            $loginResult = $this->_loginWeixin($code);
            $openid = $loginResult['openid'];
            $sessionKey = $loginResult['session_key'];
        }else{
            $openid = 'openid';
            $sessionKey = 'session_key';
			$channel = 'H5';
        }
        $headimgUrl = generateUploadFullUrl('/static/img/avatar.png');
        $user = Db::table('uni_app_users')->where('openid', $openid)->field(true)->find();
        if($user){
            Db::table('uni_app_users')->where('openid', $openid)->update([
                'session_key'=>$sessionKey,
                'latest_login_time'=>Db::raw('now()')
            ]);
            if($user['headimg_url']){
                $headimgUrl = generateUploadFullUrl($user['headimg_url']);
            }
        }else{
            Db::table('uni_app_users')->insert([
                'openid'=>$openid,
                'session_key'=>$sessionKey,
                'register_time'=>Db::raw('now()'),
                'latest_login_time'=>Db::raw('now()'),
				'channel'=>$channel
            ]);
        }
        return ['session_key'=>$sessionKey, 'headimg_url'=>$headimgUrl];
    }
     private function _loginBaidu($code){
        $url = 'https://spapi.baidu.com/oauth/jscode2sessionkey';
        $postDataArr = array(
            "code" => $code,
            "client_id" => 'wIG5AoqjLQdBVITzYtXxIxDDE0q9RGBN',
            "sk" => 'GQA89uSXvOF7WLLQhnBcnnY7Nb1SNUwd'
        );
        $headerArr = array(
            "Content-type:application/x-www-form-urlencoded"
        );
        $url .= '?';
        $url .= http_build_query($postDataArr);
        Log::notice("baidu oauth request: " . var_export($postDataArr, true));
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
        //curl_setopt($curl, CURLOPT_POST, 1);
        //curl_setopt($curl, CURLOPT_POSTFIELDS, $postDataArr);
        //curl_setopt($curl, CURLOPT_HTTPHEADER, $headerArr);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($curl);
        /*
         * {
            openid: "l214zFqNrEuIEnp6m7Y01sw8yj",
            session_key: "981ce8b151c0599acf7ad1a673c6ff5e"
           }
        {
          "errno": 10010100,
          "error": "parameter is invalid",
          "error_description": "Key: 'Code2SessionKeyParam.ClientID' Error:Field validation for 'ClientID' failed on the 'required' tag"
        }
         */
        if (empty($output)) {
            $errCode = curl_errno($curl);
            $errMsg = curl_error($curl);
            curl_close($curl);
            exception("无法获得百度服务器应答, {$errCode} - {$errMsg}");
        }
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if($httpCode != '200'){
            exception("百度应答http code: {$httpCode}");
        }
        Log::notice("baidu oauth response: {$output}");
        $jsonObj = json_decode($output, true);
        if (empty($jsonObj)) {
            exception("无法解析应答: " . $output);
        }
        if (!isset($jsonObj['openid'])) {
            exception("无法解析openid: " . $output);
        }
        $openid = $jsonObj['openid'];
        $sessionKey = $jsonObj['session_key'];
        return [
            'openid'=>$openid,
            'session_key'=>$sessionKey
        ];
    }
    private function _loginWeixin($code){
        /*
         * NOTIC: wx user info: array (
              'session_key' => 'S+3fOS4iSADfAmxo8YmVoA==',
              'openid' => 'o1uRt5ShI64Z72t7_QsKAk3deXfM',
            )^M
         */
        //更新微信配置
        wxPaySetting();
        $app = Factory::miniProgram(config('wx.mini_program'));
        $wxUser = $app->auth->session($code);
        if(!$wxUser){
            exception("微信登录应答为空");
        }
        if(!isset($wxUser['openid']) || !isset($wxUser['session_key'])){
            exception("微信登录失败: " . var_export($wxUser, true));
        }
        Log::notice("weixin oauth response: " . var_export($wxUser, true));
        $openid = $wxUser['openid'];
        $sessionKey = $wxUser['session_key'];
        return [
            'openid' => $openid,
            'session_key' => $sessionKey
        ];
    }
    public function logout($session_key){
		Db::table('uni_app_users')->where('session_key', $session_key)->update(['session_key'=>'']);
	}
    public function subjectsPopular(){
		$rows = Db::query("select id, name, subtitle, image_url, banner_img, items, participants_show as participants, current_price 
							from subject 
							where FIND_IN_SET('popular', label) and delete_flag=0 and status=" . IndexDefs::ENTITY_PUBLISH_STATUS . " and uni_app=1
							ORDER BY RAND() LIMIT 4");
		foreach($rows as &$row){
            $imageUrl = $row['image_url'];
            //图片缩略图
            $row['image_url'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 300));
            //轮播缩略图
            $row['banner_img'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 280));
            $row['participants'] = formatTimes($row['participants']);
			//分类
			$categoryNames = Db::table('subject_category_relate')->alias('SCR')
                ->join('categories C', 'SCR.category_id=C.id and SCR.subject_id='.$row['id'])
                ->column('C.name');
            $row['category_names'] = $categoryNames;
        }
        return $rows;
	}
    public function subjectsFeatured(){
		$rows = Db::query("select id, name, subtitle, image_url, banner_img, items, participants_show as participants, current_price 
							from subject 
							where FIND_IN_SET('featured', label) and delete_flag=0 and status=" . IndexDefs::ENTITY_PUBLISH_STATUS . " and uni_app=1
							order by sort asc");
		foreach($rows as &$row){
            $imageUrl = $row['image_url'];
            //图片缩略图
            $row['image_url'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 300));
            //轮播缩略图
            $row['banner_img'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 280));
            $row['participants'] = formatTimes($row['participants']);
			//分类
			$categoryNames = Db::table('subject_category_relate')->alias('SCR')
                ->join('categories C', 'SCR.category_id=C.id and SCR.subject_id='.$row['id'])
                ->column('C.name');
            $row['category_names'] = $categoryNames;
        }
        return $rows;
	}
    public function subjectsInCategory($categoryId, $kw){
		$where = ['S.uni_app'=>1];
		$where['S.delete_flag'] = 0;
        //发布
        $where['S.status'] = ['in', [IndexDefs::ENTITY_PUBLISH_STATUS]];
		
		if($categoryId == 0){
            //全部
			if($kw){
				$where['S.name'] = ['like', '%' . $kw . '%'];
			}
            $rows = Db::table('subject')->alias('S')
                ->where($where)
                ->order('S.sort asc')
                ->field('S.id,S.name,S.subtitle,S.image_url,S.banner_img,S.items,S.participants_show as participants,S.current_price')
                ->select();
		}else if($categoryId == -1){
            //免费
            $where['S.current_price'] = 0;
            $rows = Db::table('subject')->alias('S')
                ->where($where)
                ->order('S.sort asc')
                ->field('S.id,S.name,S.subtitle,S.image_url,S.banner_img,S.items,S.participants_show as participants,S.current_price')
                ->select();
        }else{
			$rows = Db::table('subject')->alias('S')
				->join('subject_category_relate SCR', 'S.id=SCR.subject_id and SCR.category_id='.$categoryId)
				->where($where)
				->order('S.sort asc')
				->field('S.id,S.name,S.subtitle,S.image_url,S.banner_img,S.items,S.participants_show as participants,S.current_price')
				->select();
		}
        foreach($rows as &$row){
            $imageUrl = $row['image_url'];
            //图片缩略图
            $row['image_url'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 300));
            //轮播缩略图
            $row['banner_img'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 280));
            $row['participants'] = formatTimes($row['participants']);
			//分类
			$categoryNames = Db::table('subject_category_relate')->alias('SCR')
                ->join('categories C', 'SCR.category_id=C.id and SCR.subject_id='.$row['id'])
                ->column('C.name');
            $row['category_names'] = $categoryNames;
        }
        return $rows;
    }
    public function getSubject($login_user_id, $id){
        //名称(name)，副标题(subtitle)，介绍(subject_desc)，时间(expect_finish_time)(分钟)，多少人已测(participants)，多少题目(items)，
        $record = Db::table('subject')->where(['id'=>$id])->field('id,
            name,
            subtitle,
            current_price,
            expect_finish_time,
            items,
            participants_show as participants,
            subject_desc,
            subject_tip,
            image_url,
            banner_img,
            test_allow_back,
            test_allow_answer_empty,
            report_demo_images')->find();
        if(!$record){
            wexception("无法找到该测评");
        }
        //描述
        $record['subject_desc'] = htmlspecialchars_decode($record['subject_desc']);
        $record['subject_desc'] = preg_replace('/<[img|IMG].*?src=[\'|\"](.*?)[\'|\"]/', 
            '<img src="' . SITE_URL . '${1}"', 
            $record['subject_desc']);
        //$record['subject_desc'] = preg_replace('<br>', '', $record['subject_desc']);
        $imageUrl = $record['image_url'];
        $record['image_url'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 500));
        //轮播图
        $record['banner_img'] = generateUploadFullUrl(generateThumbnailUrl($imageUrl, 500));
        $record['participants'] = formatTimes($record['participants']);
		//订单
		$record['order_no'] = '';
        if($login_user_id){
            $lastOrder = Db::table('uni_app_orders')->where(['user_id'=>$login_user_id, 'subject_id'=>$id, 'finished'=>0])
                ->field('order_no')->find();
            if($lastOrder){
                $record['order_no'] = $lastOrder['order_no'];
            }
        }
        //测前提示
        $record['subject_tip'] = htmlspecialchars_decode($record['subject_tip']);
        //团队介绍
        $record['team_brief'] = <<<BBB
        <p>专业心理测评研发团队，聚集国内优秀的心理学硕士及以上人才,全面涵盖婚姻情感、情绪压力、人际关系、亲子教育、职业发展、个人成长等多领域的心理测评研发。无论你内心存在什么样的困惑，通过测评都可以找到答案。</p>
        <p><img src="SITE_URL/static/img/banner.jpg" style="max-width:100%;"></p>
        BBB;
        $record['team_brief'] = str_replace('SITE_URL', SITE_URL, $record['team_brief']);
        $record['team_brief'] = nl2br($record['team_brief']);
        //报告示例
        $record['report_demo_images'] = $record['report_demo_images']?explode(',', $record['report_demo_images']):[];
        foreach($record['report_demo_images'] as $index=>$image){
            $record['report_demo_images'][$index] = generateUploadFullUrl($image);
        }
        return $record;
    }
    protected function getOrderByNo($order_no){
        if (empty($order_no)) {
            return [];
        }
        $row = Db::table('uni_app_orders')->where(['order_no'=>$order_no])->field('*')->find();
        if ($row && !empty($row['result'])) {
            $result = json_decode($row['result'], true);
            if($result && isset($result['reportList'])) {
                $row['report_list'] = $result['reportList'];
            }else{
                Log::error("failed to decode result for subject order: {$order_no}");
                $row['report_list'] = [];
            }
        }
        return $row;
    }
    public function createOrder($login_user_id, $id, $order_no){
        $subject = Db::table('subject')->where(['id'=>$id])->field('*')->find();
        if(empty($subject)){
            wexception('无法找到该测评量表');
        }
        if($subject['items'] == 0){
            wexception('测评量表包含的题目为空');
        }
        if($order_no){
            //继续测评
            $row = $this->getOrderByNo($order_no);
            if(empty($row)){
                wexception('无法找到该订单');
            }
            if(isset($row['user_id']) && $row['user_id'] != $login_user_id){
                wexception('无权操作该测评订单');
            }
            $order = [
                'order_no'=>$row['order_no'],
                'user_id'=>$row['user_id'],
                'subject_id'=>$row['subject_id'],
                'order_amount'=>$row['order_amount'],
                'order_time'=>$row['order_time'],
                'total_items'=>$row['total_items'],
                'pay_status'=>$row['pay_status']
            ];
        }else{
            $order = [
                'order_no'=>'UNI'.date("ymdHis").$login_user_id,
                'user_id'=>$login_user_id,
                'subject_id'=>$id,
                'order_amount'=>$subject['current_price'],
                'order_time'=>date('Y-m-d H:i:s'),
                'total_items'=>$subject['items'],
                'pay_status'=>$subject['current_price'] > 0 ? Defs::PAY_WAIT : Defs::PAY_SUCCESS,
                'item_version'=>$subject['item_version']
            ];
            $res = Db::table('uni_app_orders')->insert($order);
            if (empty($res)) {
                wexception('数据库错误');
            }
        }
        return $order['order_no'];
    }
    public function regenOrder($order_no, $login_user_id=0){
        $order = $this->getOrderByNo($order_no);
        if(empty($order)){
            wexception('测评订单不存在：'.$order_no);
        }
        if($login_user_id && isset($order['user_id']) && $order['user_id'] != $login_user_id){
            wexception('无权操作该测评订单');
        }
        $subject = Db::table('subject')->where(['id'=>$order['subject_id']])->field('*')->find();
        if (empty($subject)) {
            wexception('测评不存在');
        }
        $order = [];
        $order['total_items'] = $subject['items'];
        $order['test_items'] = 0;
        $order['curr_item'] = 0;
        $order['items'] = '';
        $order['result'] = null;
        $order['finished'] = 0;
        $order['item_version'] = $subject['item_version'];
        Db::table('uni_app_orders')->where('order_no', $order_no)->update($order);
    }
    public function makeTestSubjectItems($items, $subjectItems){
         if($items){
            $subjectItemsExist = [];
            $itemExists = explode(',', $items);
            foreach ($itemExists as $itemExist) {
                $itemSections = explode('&', $itemExist);
                if(count($itemSections) != 3){
                    continue;
                }
                $itemIdExist = $itemSections[0];
                $itemTypeExist = $itemSections[1];
                $itemValueExist = $itemSections[2];
                $subjectItemsExist[$itemIdExist] = [
                    'type'=>$itemTypeExist,
                    'value'=>($itemTypeExist == Defs::QUESTION_CHECKBOX)?explode('-', $itemValueExist):$itemValueExist
                ];
            }
            foreach($subjectItems as $subjectItemId=>&$subjectItem){
                if(isset($subjectItemsExist[$subjectItemId]) && $subjectItem['type'] == $subjectItemsExist[$subjectItemId]['type']){
                    $subjectItem['value'] = $subjectItemsExist[$subjectItemId]['value'];
                }
            }
        }
        foreach($subjectItems as $subjectItemId=>&$subjectItem){
            if($subjectItem['image']){
                //缩略图
                $subjectItem['image'] = generateUploadFullUrl(generateThumbnailUrl($subjectItem['image'], 200));
            }
            $optionIndex = 1;
            while($optionIndex<=12){
                $imageField = 'image_' . $optionIndex;
                if($subjectItem[$imageField]){
                    //缩略图
                    $subjectItem[$imageField] = generateUploadFullUrl(generateThumbnailUrl($subjectItem[$imageField], 100));
                }
                $optionIndex++;
            }
        }
        //输入到js对象，会自动按照key进行升序排序，增加字母前缀，禁用自动排序
        $subjectItemsClone = [];
        $index = 0;
        foreach($subjectItems as $key=>$item){
            //保留第一个元素prev_id=0, 最后一个元素next_id=0
            if($index > 0){
                $item['prev_id'] = 'id_' . $item['prev_id'];
            }
            if($index < (count($subjectItems) - 1)){
                $item['next_id'] = 'id_' . $item['next_id'];
            }
            $subjectItemsClone['id_' . $key] = $item;
            $index++;
        }
        return $subjectItemsClone;
    }
    public function answer($order_no, $item_id, $item_type, $item_option, $login_user_id=0){
        try {
            $order = $this->getOrderByNo($order_no);
            if (empty($order)) {
                exception('无法找到该测评订单');
            }
            if ($login_user_id && isset($order['user_id']) && $order['user_id'] != $login_user_id) {
                exception('无权操作该测评订单');
            }
            if ($order['finished']) {
                exception('测评已完成');
            }
			$subject = Subjects::I()->getSubjectById($order['subject_id']);
	        if(empty($subject)){
	            exception('该测评订单关联量表丢失：'.$order_no);
	        }
			if($order['item_version'] != $subject['item_version']){
                //测评项目版本发生了变更，需要重新测评
                exception("测评项目版本发生了变更，需要重新测评", -1);//特殊异常，特殊处理
            }
            //量表
            $subjectItems = Subjects::I()->getSubjectItems($order['subject_id']);
            if(empty($subjectItems)){
                exception('量表项目不存在');
            }
            if(!isset($subjectItems[$item_id])){
                exception('量表题目不存在');
            }
            $item = $subjectItems[$item_id];
            if (empty($item)) {
                exception('评测题目不存在：'.$item_id);
            }
            //更新
            $update = [];
            $update['curr_item'] = $item_id;
            $answer = [];

            if ($order['test_items'] == '0') {
                $update['test_items'] = 1;
            } else {
                //解析已有的答案
                $itemExists = explode(',', $order['items']);
                foreach ($itemExists as $itemExist) {
                    $itemIdExist = explode('&', $itemExist)[0];
                    if($itemIdExist == $item_id){
                        //忽略之后的已存项目，对“上一题”非常重要
                        break;
                    }
                    $answer[$itemIdExist] = $itemExist;
                }
                //已测试的题目数量
                $update['test_items'] = count($answer) + 1;
            }
            if($item_type == Defs::QUESTION_TEXT){
                //', &'是特殊字符, 必须将其替换
                $item_option = htmlspecialchars_decode($item_option);
                $item_option = str_replace(',', ';', $item_option);
                $item_option = str_replace('&', ' ', $item_option);
                $item_option = htmlspecialchars($item_option);
            }else if($item_type == Defs::QUESTION_CHECKBOX){
                //确保$item_option must be array
                if(empty($item_option)) $item_option = [];
                if(is_string($item_option)){
                    $item_option = htmlspecialchars_decode($item_option);
                    $item_option = json_decode($item_option, true);
                }
                //多选, 用-隔开
                $item_option = join('-', $item_option);
            }
            $answer[$item_id] = $item_id . '&' . $item_type . '&' . $item_option;
            $update['items'] = join(',', $answer);

            if (empty($item['next_id'])) {
                //测评结束
                $update['finished'] = 1;
                $update['finish_time'] = date('Y-m-d H:i:s');
                $result = SubjectLogic::I()->generateTestResult($order['subject_id'], Subjects::I()->parseOrderItems($update['items']));
                $update['warning_level'] = Defs::MEASURE_WARNING_UNKOWN_LEVEL;
                array_walk($result, function($item) use (&$update){
                    //取最大值作为订单的预警级别
                    if(!isset($item['warning_level'])){
                        return;
                    }
                    if($item['warning_level'] > $update['warning_level']){
                        $update['warning_level'] = $item['warning_level'];
                    }
                });
                //测评结果
                $update['result'] = json_encode(['reportList'=>$result], JSON_UNESCAPED_UNICODE);
            }
            //更新
            Db::table('uni_app_orders')->where(['order_no'=>$order_no])->update($update);
            $order = array_merge($order,$update);
        } catch (\Exception $e) {
			$exceptionCode = $e->getCode();
            if($exceptionCode == -1){
                //测评项目版本变更
                wexception('测评项目版本变更', -1);
            }
            wexception($e->getMessage());
        }
        return ['finished'=>$order['finished']];
    }  
}