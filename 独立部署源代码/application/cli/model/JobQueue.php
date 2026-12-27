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
namespace app\cli\model;
use app\cli\controller\Jobs;
use think\Log;
use think\Model;
use app\Defs;

class JobQueue extends Model{
    protected $pk = 'id';
    protected $table = 'job_queue';

    /**
     * 状态定义
     */
    const JOB_STATUS_QUEUED = 1;
    const JOB_STATUS_RUNNING = 2;
    const JOB_STATUS_DONE = 3;
    const JOB_STATUS = [
        self::JOB_STATUS_QUEUED => ['value'=>self::JOB_STATUS_QUEUED, 'label'=>'排队中', 'cls'=>'default'],
        self::JOB_STATUS_RUNNING => ['value'=>self::JOB_STATUS_RUNNING, 'label'=>'运行中', 'cls'=>'secondary'],
        self::JOB_STATUS_DONE => ['value'=>self::JOB_STATUS_DONE, 'label'=>'已完成', 'cls'=>'success'],
    ];
    /**
     * 结果定义
     */
    const JOB_RESULT_PENDING = '待定';
    const JOB_RESULT_SUCCESS = '成功';
    const JOB_RESULT_FAILURE = '失败';
    //获取器定义
    public function getExecuteTimeAttr($value){
        return $value;
    }
    public function getExecuteEndTimeAttr($value){
        return $value;
    }

    public function failJob($message = '') {
        return $this->resolveJob(self::JOB_RESULT_FAILURE, $message);
    }

    public function resolveJob($result, $message = ''){
        Log::record("Resolving job {$this->id} as {$result}: {$message}");
        $this->status = self::JOB_STATUS_DONE;
        $this->message = truncateString($message, 1024);
        $this->result = $result;
        $this->execute_end_time = date('Y-m-d H:i:s');
        $this->save();
        Scheduler::update(['last_run'=>date('Y-m-d H:i:s')],['id'=>$this->scheduler_id]);
        return true;
    }

    public function runJob(){
        $jobs = new Jobs();
        $func = $this->target;
        $callable_name = null;
        if(false == is_callable([$jobs, $func], false, $callable_name)) {
            $this->failJob('Not Callable: ' . $callable_name);
            return false;
        }
        try{
            $resultMsg = call_user_func([$jobs, $func]);
            $this->resolveJob(self::JOB_RESULT_SUCCESS, $resultMsg);
            return true;
        }catch(\Exception $e){
            $this->failJob($e->getMessage());
            return false;
        }
    }
}