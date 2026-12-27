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

namespace app\index\model;

class Attachments extends Base
{
    protected $table = 'attachments';
    protected $pk = 'attachment_id';
    protected static $audit_fields = [
        'original_name' => '原文件名',
        'description' => '描述',
        'attachment_type' => '文件类别'
    ];
    protected static $audit_field_translates = [
        'attachment_type' => 'translateAttachmentType'
    ];

    protected static function translateAttachmentType($type)
    {
        if (isset(\app\index\logic\Attachments::$attachTypeDefs[$type])) {
            return \app\index\logic\Attachments::$attachTypeDefs[$type]['label'];
        }else{
            return '';
        }
    }
    protected static $audit_record_id_field = 'external_id';
}