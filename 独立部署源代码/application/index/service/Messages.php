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
use think\Debug;
use think\Db;
use app\index\logic\Messages as MessagesLogic;
use app\index\logic\Admins as AdminsLogic;

class Messages extends Base
{
    public function __construct(){}       
    /**
     * 系统通知(所有管理员)
     *
     * @param  mixed $title
     * @param  mixed $content
     * @return void
     */
    public function sendAdminMessage($title='', $content=''){
        $messagesLogic = MessagesLogic::newObj();
        $adminsLogic = AdminsLogic::newObj();

        $adminIds = $adminsLogic->getAdminIds();
        foreach($adminIds as $adminId) {
            $messageId = $messagesLogic->add(
                MessagesLogic::MESSAGE_ADMIN_SYSTEM_CATEGORY,
                empty($title) ? MessagesLogic::$messageCategoryDefs[MessagesLogic::MESSAGE_ADMIN_SYSTEM_CATEGORY] : mb_substr($title, 0, 200),
                empty($content) ? MessagesLogic::$messageCategoryDefs[MessagesLogic::MESSAGE_ADMIN_SYSTEM_CATEGORY] : $content,
                $adminId);
            if (!$messageId) {
                Log::error("failed to add message to $adminId");
            }
        }
        return true;
    }
}