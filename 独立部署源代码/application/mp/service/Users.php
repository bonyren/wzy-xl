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
namespace app\mp\service;

use app\Defs;
use app\index\model\Customer;
use think\Db;
use think\Cookie;

class Users extends Bases
{

    public function getUserById($id)
    {
        $user = Db::table('customer')->where(['id'=>$id])->field(true)->find();
        if (empty($user)) {
            $user = [
                'nickname'=>'',
                'headimg_url'=>'',
                'real_name'=>'',
                'age'=>'',
                'organization_id'=>0,
                'profession'=>'',
                'company'=>'',
                'job'=>'',
                'work_age'=>'',
                'disease'=>'',
                'idcard'=>'',
                'sex'=>1,
                'channel_id'=>Defs::CHANNEL_WX
            ];
        }
        return $user;
    }

    public function getUserByOpenid($openid)
    {
        $uid = Db::table('customer')->where(['openid'=>$openid])->value('id');
        if (empty($uid)) {
            return [];
        }
        return $this->getUserById($uid);
    }

    public function setLoginSession($user){
        session('user',[
            'id' => $user['id'],
            'openid' => $user['openid'],
            'nickname' => $user['nickname'],
            'headimg_url' => $user['headimg_url']
        ]);
    }

    //通过微信用户信息创建用户
    public function saveUserFromWx($wx_user)
    {
        if (empty($wx_user['openid'])) {
            exception('获取微信授权用户信息失败');
        }
        //nickname "微信用户"虚拟用户
        $user = $this->getUserByOpenid($wx_user['openid']);
        if ($user) {
            //更新最后登录时间
            Db::table('customer')->where('openid', $wx_user['openid'])->update([
                'nickname' => $wx_user['nickname'],
                'headimg_url' => $wx_user['headimgurl'],
                'city' => $wx_user['city'],
                'province' => $wx_user['province'],
                'country' => $wx_user['country'],
                'sex' => $wx_user['sex'],
                'latest_login_time'=>Db::raw('now()')
            ]);
            return $user;
        }
        //新增
        $data = [
            'openid' => $wx_user['openid'],
            'nickname' => $wx_user['nickname'],
            'headimg_url' => $wx_user['headimgurl'],
            'city' => $wx_user['city'],
            'province' => $wx_user['province'],
            'country' => $wx_user['country'],
            'sex' => $wx_user['sex'],
            'register_time'=>Db::raw('now()'),
            'latest_login_time'=>Db::raw('now()')
        ];
        $data['id'] = Db::table('customer')->insertGetId($data);
        if (empty($data['id'])) {
            exception('创建用户失败：'.$data['openid']);
        }

        return $data;
    }
}