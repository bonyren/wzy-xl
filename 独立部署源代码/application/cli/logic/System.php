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
namespace app\cli\logic;
use think\Log;
use think\Db;
use app\Defs;
use app\index\logic\Defs as IndexDefs;
class System{
    public function __construct(){}
    public function detectSlowQuery(){
        //$logFile = "C:\\amp\\mysql_data\\mysql-slow.log";
        $logFile = "/var/log/mysql/slow_query_log.log";
        $beginDate = date('Y-m-d');
        //$beginDate = '2020-04-01';
        $totalDetectedCount = 0;
        $handle = fopen($logFile, "r");
        if(!$handle){
            echo "failed to open file: " . $logFile . "\n";
            //return "failed to open file: " . $logFile;
            exception("failed to open file: " . $logFile);
        }
        $occur_time = $occur_user = $occur_thread = $query_time = $lock_time = $rows_sent = $rows_examined = $occur_sql = '';
        while(($line = fgets($handle)) !== false) {
            if(empty($line)){
                continue;
            }
            /*
			# Time: 2021-10-13T06:49:37.885103Z
			# User@Host: root[root] @ localhost [127.0.0.1]  Id: 10629
			# Query_time: 212.357958  Lock_time: 0.000052 Rows_sent: 134314  Rows_examined: 134314
			use xinling_own;
			SET timestamp=1634107565;
			SELECT * FROM `subject_model`;
            */
            $prefixTrait = '# Time: ';
            $pos = strpos($line, $prefixTrait);
            if($pos !== 0){
                if($occur_time){
                    $occur_sql .= $line;
                }
                continue;
            }
            if($occur_time){
                //save to db;
                if(strtotime($occur_time) > strtotime($beginDate)){
                    $existInDb = Db::table('slow_query')->where(['occur_time'=>$occur_time])->count();
                    if(!$existInDb){
                        Db::table('slow_query')->insert([
                            'occur_time'=>$occur_time,
                            'occur_user'=>$occur_user,
                            'occur_thread'=>$occur_thread,
                            'query_time'=>$query_time,
                            'lock_time'=>$lock_time,
                            'rows_sent'=>$rows_sent,
                            'rows_examined'=>$rows_examined,
                            'occur_sql'=>$occur_sql
                        ]);
                        $totalDetectedCount++;
                        echo "totalDetectedCount: {$totalDetectedCount}\n";
                    }
                }
                $occur_time = $occur_user = $occur_thread = $query_time = $lock_time = $rows_sent = $rows_examined = $occur_sql = '';
            }
            //occur_time
            $occur_time = substr($line, strlen($prefixTrait));
            $occur_time = trim($occur_time);
            $occur_time = date('Y-m-d H:i:s', strtotime($occur_time));
            //user
            if(($line = fgets($handle)) === false){
                break;
            }
            $prefixTrait = '# User@Host: ';
            if(strpos($line, $prefixTrait) === 0){
                $occur_user = substr($line, strlen($prefixTrait));
                $occur_user = trim($occur_user);
            }
            //query_time
            //lock_time
            //rows_sent
            //rows_examined
            if(($line = fgets($handle)) === false){
                break;
            }
            //# Query_time: 23.544357  Lock_time: 0.000575  Rows_sent: 1143  Rows_examined: 6354799
            $matches = [];
            $result = preg_match("/Query_time:\s*([0-9.]+)\s*Lock_time:\s*([0-9.]+)\s*Rows_sent:\s*([0-9.]+)\s*Rows_examined:\s*([0-9.]+)\s*/", $line, $matches);
            if($result && count($matches) == 5){
                $query_time = $matches[1];
                $lock_time = $matches[2];
                $rows_sent = $matches[3];
                $rows_examined = $matches[4];
            }
            //sql
            $occur_sql = '';
        }
        //最后一条
        if($occur_time){
            //save to db;
            if(strtotime($occur_time) > strtotime($beginDate)){
                $existInDb = Db::table('slow_query')->where(['occur_time'=>$occur_time])->count();
                if(!$existInDb){
                    Db::table('slow_query')->insert([
                        'occur_time'=>$occur_time,
                        'occur_user'=>$occur_user,
                        'occur_thread'=>$occur_thread,
                        'query_time'=>$query_time,
                        'lock_time'=>$lock_time,
                        'rows_sent'=>$rows_sent,
                        'rows_examined'=>$rows_examined,
                        'occur_sql'=>$occur_sql
                    ]);
                    $totalDetectedCount++;
                    echo "totalDetectedCount: {$totalDetectedCount}\n";
                }
            }
            $occur_time = $occur_user = $occur_thread = $query_time = $lock_time = $rows_sent = $rows_examined = $occur_sql = '';
        }
        fclose($handle);
        return "totalDetectedCount: {$totalDetectedCount}";
    }
}