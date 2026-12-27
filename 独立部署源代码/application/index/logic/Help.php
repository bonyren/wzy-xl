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

class Help extends Base{
    const HELP_TOPIC_HOW_TO_CREATE_PROJECT = 1;
    public static $helpTopicDefs = [
        self::HELP_TOPIC_HOW_TO_CREATE_PROJECT=>[
            'title'=>'如何创建项目?',
            'tpl'=>'how_to_create_project'
        ]
    ];
    protected function __construct(){
        parent::__construct();
    }
    public function getText($topicId){
        if(!array_key_exists($topicId, self::$helpTopicDefs)){
            return '';
        }
        return sprintf('<a href="javascript:;" onclick="return window.baseModule.help(%d)">%s</a>', $topicId, self::$helpTopicDefs[$topicId]['title']);
    }
    public function getTpl($topicId){
        if(!array_key_exists($topicId, self::$helpTopicDefs)){
            return false;
        }
        return self::$helpTopicDefs[$topicId]['tpl'];
    }
}