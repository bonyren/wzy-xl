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
namespace app\index\logic;
use app\index\model\Setting;
use think\Debug;
use think\Db;
use think\Log;
use think\Request;
use think\Session;
use app\index\service\RequestContext;
use app\index\logic\Defs;
use app\index\logic\Attachments as AttachmentsLogic;

class ProgressLogs extends Base{
    const PROGRESS_LOG_ALL_CATEGORY = 0;
    const PROGRESS_LOG_FUND_COLLECT_CATEGORY = 1;
    const EVENT_LOG_FUND_MANAGE_CATEGORY = 2;
    const SHAREHOLDER_DECISION_CATEGORY = 3;
    const INVESTED_SUPPORT_CATEGORY = 5;
    const INVESTED_PROGRESS_CATEGORY = 6;
    const PROGRESS_LOG_PARTNER_CATEGORY = 7;
    public static $progressLogCategoryDefs = [
        self::PROGRESS_LOG_FUND_COLLECT_CATEGORY=>'基金募集进度',
        self::EVENT_LOG_FUND_MANAGE_CATEGORY=>'基金管理事件',
        self::SHAREHOLDER_DECISION_CATEGORY=>'会议决议', //项目投后
        self::INVESTED_SUPPORT_CATEGORY=>'投后支持', //项目投后
        self::INVESTED_PROGRESS_CATEGORY=>'进展描述', //项目投后
        self::PROGRESS_LOG_PARTNER_CATEGORY=>'合伙人进展'
    ];

    protected function __construct(){
        parent::__construct();
    }

    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = 'progress_log_id',
                         $order = 'desc',
                         $category = \app\index\logic\ProgressLogs::PROGRESS_LOG_ALL_CATEGORY,
                         $externalId=0){
        $limit = ($page - 1) * $rows . "," . $rows;
        if($sort == 'progress_log_id'){
            $order = 'progress_log_id ' . $order;
        }else{
            $order = 'progress_log_id desc';
        }
        $conditions = ['external_id'=>$externalId];
        if($category){
            $conditions['category'] = $category;
        }
        $totalCount = Db::table('progress_logs')->where($conditions)->count();
        $records = Db::table('progress_logs')->where($conditions)->limit($limit)->order($order)->select();

        $admin_ids = [];
        $contact_ids = [];
        foreach ($records as $v) {
            $admin_ids[$v['admin_id']] = $v['admin_id'];
            $contact_ids[$v['contact_ids']] = $v['contact_id'];
        }

        $contacts = Db::table('contacts')->where('id','in',$contact_ids)->column('name','id');
        $admins = Db::table('admins')->where('admin_id','in',$admin_ids)->column('realname','admin_id');
        foreach ($records as $k=>$v) {
            if ($v['contact_id']) {
                $records[$k]['realname'] = $contacts[$v['contact_id']] . '（项目方）';
            } else {
                $records[$k]['realname'] = $admins[$v['admin_id']];
            }
        }

        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }

    public function get($id)
    {
        $row = Db::table('progress_logs')->where('progress_log_id',$id)->find();
        if (empty($row)) {
            $row = [];
        }
        return $row;
    }

    public function add($category, $externalId, $infos){
        $datas = [];
        $datas['category'] = $category;
        $datas['external_id'] = $externalId;
        $datas['occur_date'] = !emptyInArray($infos, 'occur_date')?$infos['occur_date']:null;
        $datas['title'] = empty($infos['title']) ? '' : $infos['title'];
        $datas['entry'] = !emptyInArray($infos, 'entry')?$infos['entry']:'';
        $datas['entered'] = date('Y-m-d H:i:s');
        $datas['admin_id'] = intval(RequestContext::I()->loginUserId);
        $datas['show_timeline'] = intval($infos['show_timeline']);
        $newProgressLogId = Db::table('progress_logs')->insertGetId($datas);
        if($infos['attaches']){
            AttachmentsLogic::I()->relateAttaches($infos['attaches'],$newProgressLogId);
        }
        return true;
    }

    public function delete($progressLogId){
        AttachmentsLogic::I()->deleteAttaches($progressLogId, AttachmentsLogic::ATTACH_PROGRESS_LOGS);
        $result = Db::table('progress_logs')->where('progress_log_id', $progressLogId)->delete();
        return $result>0?true:false;
    }
}