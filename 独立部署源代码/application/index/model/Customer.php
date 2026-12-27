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
use think\Model;
use think\Log;
/*

*/
class Customer extends Model{
    protected $table = 'customer';
    protected $pk = 'id';
    public function setAgeAttr($value){
      if(empty($value)){
        return null;
      }
      return $value;
    }
    public function setWorkAgeAttr($value){
      if(empty($value)){
        return null;
      }
      return $value;
    }
}