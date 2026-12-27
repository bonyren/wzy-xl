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

class Base{
    protected function __construct(){
    }
    protected static $_instances = [];
    /**
     * @return static
     */
    public static function I() {
        $called_class = get_called_class();
        if (!isset(self::$_instances[$called_class])) {
            self::$_instances[$called_class] = new $called_class();
        }
        return self::$_instances[$called_class];
    }

    /**
     * @return static
     */
    public static function newObj(){
        $logicClass = static::class;
        return new $logicClass();
    }
    /********************************************/
    public function getLastErrorText(){
        return $this->lastErrorText;
    }
    protected $lastErrorText = '';
}