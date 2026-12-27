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
use think\Db;
use think\Log;
use app\index\model\Attachments as AttachmentsModel;
use app\Defs;
use app\index\logic\Defs as IndexDefs;

class Attachments extends Base
{
    //attachmentType定义
    const ATTACH_SUBJECT_MODEL_TABLE = 1;//测评模型表
    const ATTACH_SUBJECT_STANDARD_TABLE = 2;//测评得分评估表
    const ATTACH_SUBJECT_ITEM_TABLE = 3;//测试题目表
    const ATTACH_PROGRESS_LOGS = 4;
    public static $attachTypeDefs = [
        self::ATTACH_SUBJECT_MODEL_TABLE  => ['label'=>'测评模型表'],
        self::ATTACH_SUBJECT_STANDARD_TABLE  => ['label'=>'测评得分评估表'],
        self::ATTACH_SUBJECT_ITEM_TABLE  => ['label'=>'测评题目表'],
        self::ATTACH_PROGRESS_LOGS  => ['label'=>'进度日志'],
    ];
    protected function __construct(){
        parent::__construct();
    }
    public function insertAttach(
        $originalName,
        $saveName,
        $mimeType,
        $fileSize,
        $description,
        $attachmentType,
        $externalId,
        $externalId2=0
    ){
        $attachmentsModel = new AttachmentsModel;
        $attachmentsModel->data([
            'original_name'=>$originalName,
            'save_name'=>$saveName,
            'mime_type'=>$mimeType,
            'description'=>$description,
            'size'=>$fileSize,
            'attachment_type'=>$attachmentType,
            'external_id'=>intval($externalId),
            'external_id2'=>intval($externalId2),
            'entered'=>Db::raw('now()')
        ]);
        $attachmentsModel->save();
        $attachmentId = $attachmentsModel->attachment_id;
        Log::notice("the new attachment id: " . $attachmentId);
        return $attachmentId;
    }
    public function getAttaches($attachmentType, $externalId, $externalId2=0){
        if (empty($externalId)) {
            return [];
        }
        $conditions = [
            'attachment_type'=>$attachmentType,
            'external_id'=>$externalId,
            'status'=>IndexDefs::ATTACHMENT_OK
        ];
        if ($externalId2) {
            $conditions['external_id2'] = $externalId2;
        }
        $attaches = Db::table('attachments')->where($conditions)
            ->field('attachment_id,
            original_name,
			save_name,
			mime_type,
			description,
			size,
			attachment_type,
			external_id,
			external_id2,
			entered')
            ->order('attachment_id','desc')
            ->select();
        return $attaches;
    }
    public function getAttachById($attachmentId){
        return Db::table('attachments')->where(['attachment_id'=>$attachmentId])->find();
    }
    public function deleteAttach($attachmentId){
        if ($attachmentId && !is_array($attachmentId)) {
            $attachmentId = explode(',',$attachmentId);
        }
        $where['attachment_id'] = count($attachmentId)>1 ? ['in',$attachmentId] : $attachmentId[0];
        AttachmentsModel::where($where)->setField('status',IndexDefs::ATTACHMENT_DEL);
        return true;
    }
    public function deleteAttaches($externalId, $attachmentType){
        Db::table('attachments')
            ->where(['attachment_type'=>$attachmentType,'external_id'=>$externalId,'status'=>IndexDefs::ATTACHMENT_OK])
            ->setField('status',IndexDefs::ATTACHMENT_DEL);
        return true;
    }
    /**
     * 关联附件
     * @param string|array $attachment_id
     * @param int $external_id
     * @param int $external_id2
     */
    public function relateAttaches($attachment_ids, $external_id, $external_id2=0){
        if (empty($attachment_ids)) {
            return;
        }
        if (!is_array($attachment_ids)) {
            $attachment_ids = explode(',', $attachment_ids);
        }
        $save = [];
        $save['external_id'] = $external_id;
        if ($external_id2) {
            $save['external_id2'] = $external_id2;
        }
        Db::table('attachments')
            ->where(['attachment_id'=>['in',$attachment_ids]])
            ->update($save);
    }
}