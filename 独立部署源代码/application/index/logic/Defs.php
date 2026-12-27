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
class Defs{
	const AUTHORIZE_READ_ONLY_TYPE = 1;//只读
    const AUTHORIZE_READ_WRITE_TYPE = 2;//读写
	const AUTHORIZE_TYPE_DEFS = [
		self::AUTHORIZE_READ_ONLY_TYPE=>'只读',
		self::AUTHORIZE_READ_WRITE_TYPE=>'读写'
	];
	/** 附件状态定义 */
	const ATTACHMENT_OK = 1; //正常
	const ATTACHMENT_DEL = -1; //删除

	/************************************************************** */
	//量表的状态定义
	//const SUBJECT_UNKNOWN_STATUS = 0;//未知
	const ENTITY_DRAFT_STATUS = 1;//草稿
	const ENTITY_PUBLISH_STATUS = 2;//发布
	const ENTITY_END_STATUS = 3;//中止服务
	public static $entityStatusDefs = [
		//self::SUBJECT_UNKNOWN_STATUS=>'未知',
		self::ENTITY_DRAFT_STATUS=>'草稿',
		self::ENTITY_PUBLISH_STATUS=>'发布',
		self::ENTITY_END_STATUS=>'中止服务'
	];
	public static $entityStatusHtmlDefs = [
		//self::SUBJECT_UNKNOWN_STATUS=>'未知',
		self::ENTITY_DRAFT_STATUS=>'<span class="badge badge-default">草稿</span>',
		self::ENTITY_PUBLISH_STATUS=>'<span class="badge badge-success">发布</span>',
		self::ENTITY_END_STATUS=>'<span class="badge badge-danger">中止服务</span>'
	];
	//专家状态定义
	const EXPERT_ALL_STATUS = 0;
	const EXPERT_ACTIVE_STATUS = 1;
	const EXPERT_HOLIDAY_STATUS = 2;
	const PARTNER_LEAVE_STATUS = 3;
	public static $expertStatusDefs = [
		self::EXPERT_ACTIVE_STATUS=>'有效',
		self::EXPERT_HOLIDAY_STATUS=>'休假',
		self::PARTNER_LEAVE_STATUS=>'离职'
	];
	public static $expertStatusHtmlDefs = [
		self::EXPERT_ACTIVE_STATUS=>'<span class="badge badge-success">有效</span>',
		self::EXPERT_HOLIDAY_STATUS=>'<span class="badge badge-secondary">休假</span>',
		self::PARTNER_LEAVE_STATUS=>'<span class="badge badge-default">离职</span>'
	];
	//应用状态定义
	const APP_ALL_STATUS = 0;
	const APP_ACTIVE_STATUS = 1;
	const APP_DISABLED_STATUS = 2;
	const APP_STATUS_DEFS = [
		self::APP_ALL_STATUS=>'未知',
		self::APP_ACTIVE_STATUS=>'有效',
		self::PARTNER_LEAVE_STATUS=>'禁用'
	];
	const APP_STATUS_HTML_DEFS = [
		self::APP_ALL_STATUS=>'<span class="badge badge-default">未知</span>',
		self::APP_ACTIVE_STATUS=>'<span class="badge badge-success">有效</span>',
		self::PARTNER_LEAVE_STATUS=>'<span class="badge badge-warning">禁用</span>'
	];
	public static $iconClsDefs = [
		//'ok'=>'fa fa-check',
		//'cancel'=>'fa fa-close',
		'ok'=>'icons-tick',
		'cancel'=>'icons-cross',
		'add'=>'fa fa-plus-circle',
		'edit'=>'fa fa-pencil-square',
		'delete'=>'fa fa-trash-o',
		'view'=>'fa fa-eye',
		'search'=>'fa fa-search',
		'reset'=>'fa fa-reply',
		'save'=>'fa fa-save',
		'refresh'=>'fa fa-refresh'
	];


	public static $appointIntervalDefs = [
		'9:00-10:00',
		'10:00-11:00',
		'11:00-12:00',
		'12:00-13:00',
		'13:00-14:00',
		'14:00-15:00',
		'15:00-16:00',
		'16:00-17:00',
		'17:00-18:00',
		'18:00-19:00',
		'19:00-20:00',
		'20:00-21:00'
	];
	const APPOINT_START_TIME = '09:00';
	const APPOINT_END_TIME = '21:00';

	public static $appointDayDefs = [
		1=>'星期一',
		2=>'星期二',
		3=>'星期三',
		4=>'星期四',
		5=>'星期五',
		6=>'星期六',
		0=>'星期日'
	];
    /**
     * 预约订单的状态
     */
	const ORDER_PENDING_STATUS = 1;
	const ORDER_APPOINTED_STATUS = 2;
	const ORDER_FINISH_STATUS = 3;
	const ORDER_CANCELLED_STATUS = 4;
	public static $orderStatusDefs = [
		self::ORDER_PENDING_STATUS=>'待确认',
		self::ORDER_APPOINTED_STATUS=>'已预约',
		self::ORDER_FINISH_STATUS=>'已完成',
		self::ORDER_CANCELLED_STATUS=>'已取消'
	];
	public static $orderStatusHtmlDefs = [
		self::ORDER_PENDING_STATUS=>'<span class="badge badge-secondary">待确认</span>',
		self::ORDER_APPOINTED_STATUS=>'<span class="badge badge-success">已预约</span>',
		self::ORDER_FINISH_STATUS=>'<span class="badge badge-info">已完成</span>',
		self::ORDER_CANCELLED_STATUS=>'<span class="badge badge-danger">已取消</span>'
	];
	public static $orderStatusMpHtmlDefs = [
		self::ORDER_PENDING_STATUS=>'<ion-text color="secondary">待确认</ion-text>',
		self::ORDER_APPOINTED_STATUS=>'<ion-text color="action">已预约</ion-text>',
		self::ORDER_FINISH_STATUS=>'<ion-text color="primary">已完成</ion-text>',
		self::ORDER_CANCELLED_STATUS=>'<ion-text color="danger">已取消</ion-text>'
	];

	const APPOINT_FACE2FACE_MODE = 1;
	const APPOINT_VIDEO_MODE = 2;
	public static $appointModeDefs = [
		self::APPOINT_FACE2FACE_MODE=>'面对面咨询',
		self::APPOINT_VIDEO_MODE=>'视频咨询'
	];
	public static $appointModeHtmlDefs = [
		self::APPOINT_FACE2FACE_MODE=>'<span class="badge badge-primary" title="面对面咨询"><i class="fa fa-user"></i></span>',
		self::APPOINT_VIDEO_MODE=>'<span class="badge badge-danger" title="视频咨询"><i class="fa fa-video-camera"></i></span>'
	];
    /**
     * 测评订单的状态
     */
    const SUBJECT_ORDER_UNFINISHED_STATUS = 0;
    const SUBJECT_ORDER_FINISHED_STATUS = 1;
    public static $subjectOrderStatusDefs = [
        self::SUBJECT_ORDER_UNFINISHED_STATUS=>'未完成',
        self::SUBJECT_ORDER_FINISHED_STATUS=>'已完成',
    ];
    public static $subjectOrderStatusHtmlDefs = [
        self::SUBJECT_ORDER_UNFINISHED_STATUS=>'<span class="badge badge-secondary">未完成</span>',
        self::SUBJECT_ORDER_FINISHED_STATUS=>'<span class="badge badge-info">已完成</span>',
    ];

	//测评购买模式
    //const SUBJECT_TEST_PAY_MODEL = 1;//先测评再购买
    //const SUBJECT_PAY_TEST_MODEL = 2;//先购买再测评

    const SURVEY_ENTER_PERSONAL_DATA_NAME = 'name';
    const SURVEY_ENTER_PERSONAL_DATA_SEX = 'sex';
    const SURVEY_ENTER_PERSONAL_DATA_AGE = 'age';
    const SURVEY_ENTER_PERSONAL_DATA_MOBILE = 'mobile';
    const SURVEY_ENTER_PERSONAL_DATA_ADDRESS = 'address';
    const SURVEY_ENTER_PERSONAL_DATA_ORGANIZATION = 'organization';
    const SURVEY_ENTER_PERSONAL_DATA_ID_CARD = 'id_card';

    const SURVEY_ENTER_PERSONAL_DATA_ITEMS = [
        self::SURVEY_ENTER_PERSONAL_DATA_NAME=>'姓名',
        self::SURVEY_ENTER_PERSONAL_DATA_SEX=>'性别',
        self::SURVEY_ENTER_PERSONAL_DATA_AGE=>'年龄',
        self::SURVEY_ENTER_PERSONAL_DATA_MOBILE=>'手机',
        self::SURVEY_ENTER_PERSONAL_DATA_ADDRESS=>'地址',
        self::SURVEY_ENTER_PERSONAL_DATA_ORGANIZATION=>'组织',
        self::SURVEY_ENTER_PERSONAL_DATA_ID_CARD=>'身份证'
    ];
    //store index sections
    const STORE_INDEX_SECTION_BANNER = 1;//轮播
    const STORE_INDEX_SECTION_POPULAR = 2;//热门
    const STORE_INDEX_SECTION_FEATURED= 3;//精选
    const STORE_INDEX_SECTIONS = [
        self::STORE_INDEX_SECTION_BANNER=>'轮播',
        self::STORE_INDEX_SECTION_POPULAR=>'热门',
        self::STORE_INDEX_SECTION_FEATURED=>'精选'
    ];
    //store bottom tabs
    const STORE_BOTTOM_TAB_INDEX = 1;//首页
    const STORE_BOTTOM_TAB_PSYCHOLOGY = 2;//测评
    const STORE_BOTTOM_TAB_EXPERT = 3;//预约
    const STORE_BOTTOM_TAB_MY = 4;//我的
    const STORE_BOTTOM_TAB_HEALTH = 5;//健康
    const STORE_BOTTOM_TAB = [
        self::STORE_BOTTOM_TAB_INDEX=>'首页',
        self::STORE_BOTTOM_TAB_PSYCHOLOGY=>'测评',
        self::STORE_BOTTOM_TAB_EXPERT=>'预约',
        self::STORE_BOTTOM_TAB_MY=>'我的',
        self::STORE_BOTTOM_TAB_HEALTH=>'健康'
    ];
}
?>