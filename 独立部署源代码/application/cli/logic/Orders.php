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
use think\Cache;
use app\mp\service\Subjects;
use app\index\logic\License as LicenseLogic;
class Orders{
    public function __construct(){}
    public function generateReportPdfs(){
        //检查是否是有效会员
        if(!LicenseLogic::I()->checkVip()){
            return "当前不是有效的会员资格，该功能禁用";
        }
        $successCount = 0;
        $failCount = 0;
        do{
            $orders = Db::table('subject_order')->where(['finished'=>1, 'report_pdf'=>null])
                ->page(1, 100)
                ->order('id desc')
                ->field('id, order_no')
                ->select();
            if(empty($orders)){
                break;
            }
            foreach($orders as $order){
                $orderNo = $order['order_no'];
                $orderInfo = Subjects::I()->getOrderByNo($orderNo);
                if(empty($orderInfo)){
                    $failCount++;
                    continue;
                }
                ///mp/subject/report.html?auto_login_uid=2071&auto_login_sign=d978b18caea29dc75d5775d60c256da4&auto_login_timestamp=1754578121&saas_user_id=87&order_no=S2508071458162071&internalView=1&pdfView=1
                $url = url('mp/Subject/report',array_merge(
                    generateMpAutoLoginParams($orderInfo['customer_id']),
                    [
                        'order_no'=>$orderNo, 
                        'internalView'=>1,
                        'pdfView'=>1
                    ]
                ));
                $siteUrl = Cache::get('SITE_URL');
                if(empty($siteUrl)){
                    Log::error("failed to find SITE_URL in cache");
                    $failCount++;
                    continue;
                }
                $url = $siteUrl . $url;
                $apiUrl = 'http://www-tl.solarqt.com:8081/?url=' . urlencode($url);
                //http 500, 会抛出异常，终止本次运行
                $pdfFileName = file_get_contents($apiUrl);
                if(empty($pdfFileName)){
                    $failCount++;
                    continue;
                }
                $pdfUrl = 'http://www-tl.solarqt.com:8081/?file=' . urlencode($pdfFileName);
                $pdfContent = file_get_contents($pdfUrl);
                $saveName = $orderNo . '.pdf';
                $saveFullname = EXPORT_DIR . DS . 'report_pdf' . DS . $saveName;
                file_put_contents($saveFullname, $pdfContent);
                Db::table('subject_order')->where('id', $order['id'])->update(['report_pdf'=>$saveName]);
                $successCount++;
                //https://www.wzyer.com/mp/subject/report.html?auto_login_uid=2071&auto_login_sign=debae96d194c4445a5cc32e2d16e169e&auto_login_timestamp=1754557782&saas_user_id=87&order_no=S2508071458162071&internalView=1&pdfView=1
            }
            break;
        }while(true);
        return "成功:{$successCount}, 失败{$failCount}";
    }
}