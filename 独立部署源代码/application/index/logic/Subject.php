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
use think\Log;
use think\Db;
use app\index\model\Subject as SubjectModel;
use app\index\logic\Attachments as AttachmentsLogic;
use app\index\logic\Defs as IndexDefs;
use app\Defs;
use app\index\service\OperationLogs;
use app\index\service\RequestContext;
use app\common\service\WException;
use app\index\service\Wzyer as WzyerService;
use app\index\service\EventLogs as EventLogsService;
use report\algo\Ai as AiAlgo;

class Subject extends Base
{
    protected function __construct(){
        parent::__construct();
    }
    public function load($search=array(),
                         $page=1,
                         $rows=DEFAULT_PAGE_ROWS,
                         $sort = '',
                         $order = ''){
        //排序
        if($sort == 'current_price'){
            //价格
            $order = 'current_price ' . $order . ', create_time desc';
        }else if($sort == 'participants'){
            //参与人数
            $order = 'participants ' . $order . ', create_time desc';
        }else if($sort == 'total_amount'){
            //总金额
            $order = 'total_amount ' . $order . ', create_time desc';
        }else if($sort == 'sort'){
            //排序
            $order = 'sort ' . $order . ', create_time desc';
        }else if($sort == 'status'){
            //排序
            $order = 'status ' . $order . ', create_time desc';
        }else if($sort == 'rating'){
            //排序
            $order = 'rating ' . $order . ', create_time desc';
        }else{
            //默认
            $order = 'sort asc, create_time desc';
        }
        //搜索
        $conditions = [];
        //类型
        if(!empty($search['type'])){
            $conditions['type'] = $search['type'];
        }
        //分类
        if (!emptyInArray($search, 'category_id')) {
            //$conditions[] = ['exp', Db::raw("FIND_IN_SET({$search['category_id']}, category_id)")];
            $subjectIds = Db::table('subject_category_relate')->where(['category_id'=>$search['category_id']])->column('subject_id');
            if(empty($subjectIds)){
                return ['total'=>0, 'rows'=>[]];
            }
            $conditions['id'] = ['in', $subjectIds];
        }
        //名称
        if (!emptyInArray($search, 'name')) {
            $conditions['name'] = ['like', "%{$search['name']}%"];
        }
        //标签， 轮播，热门，精选
        if (!emptyInArray($search, 'label')) {
            $conditions['label'] = ['like', "%{$search['label']}%"];
        }
        //状态
        if (!emptyInArray($search, 'status')){
            $conditions['status'] = $search['status'];
        }
        //是否删除
        if(!isset($search['delete_flag'])){
            //未删除
            $conditions['delete_flag'] = 0;
        }else{
            $conditions['delete_flag'] = $search['delete_flag'];
        }
        $totalCount = Db::table('subject')->where($conditions)->count();
        $records = Db::table('subject')
            ->where($conditions)
            ->page($page, $rows)
            ->order($order)
            ->field('*')
            ->select();
        foreach($records as &$record){
            //类别
            $record['category'] = $this->getCategoryNameStr($record['id']);
            //题目数量
            $record['item_num'] = Db::table('subject_item')->where('subject_id', $record['id'])->count();
            //图片缩略图
            $record['image_url'] = generateThumbnailUrl($record['image_url'], 100);
            //轮播缩略图
            $record['banner_img'] = generateThumbnailUrl($record['banner_img'], 100);
        }
        return [
            'total'=>$totalCount,
            'rows'=>$records
        ];
    }
    //获取测评分类
    public function getAvailableCategories(){
        return Db::table('categories')->order('id asc')->column('id,name,status,img_url');
    }
    public function getCategoryNameStr($id){
        $names = Db::table('subject_category_relate')
            ->alias('SCR')
            ->join('categories C', 'SCR.category_id=C.id and SCR.subject_id='.$id)
            ->column('C.name');
        if(empty($names)){
            return '';
        }
        return implode(',', $names);
    }
    public function getCategoryIds($id){
        $categoryIds = Db::table('subject_category_relate')
            ->where('subject_id', $id)
            ->column('category_id');
        if(empty($categoryIds)) $categoryIds = [];
        return $categoryIds;
    }
    public function getDefaultSubject(){
        return [
            'id'=>0,
            'image_url'=>'',
            'banner_img'=>'',
            'name'=>'',
            'subtitle'=>'',
            'current_price'=>0,
            'expect_finish_time'=>8,
            'subject_desc'=>'',
            'subject_tip'=>'',
            'status'=>IndexDefs::ENTITY_DRAFT_STATUS,
            'rating'=>5,
            'test_allow_back'=>0,
            'test_allow_view_report'=>1,
            'uni_app'=>0,
            'participants_show'=>0,
            'test_allow_answer_empty'=>0
        ];
    }
    public function getSubject($id){
        $subject = Db::table('subject')->where('id', $id)->field(true)->find();
        return $subject;
    }
    //////////////////////////////////////////////////////////////////////////////////////    
    /**
     * 量表维度因子
     *
     * @param  mixed $subjectId
     * @param  mixed $wholeFlag
     * @return void
     */
    public function loadSubjectStandards($subjectId, $wholeFlag=false){
        $rows = Db::table('subject_standard')
            ->where(['subject_id'=>$subjectId])
            ->field('id as standard_id, latitude, statistic_weight_min, statistic_weight_max, standard_weight_min, standard_weight_max, sort, remark')
            ->order('sort asc, id asc')
            ->select();
        if(!$rows){
            $rows = [];
        }
        foreach($rows as &$row){
            $standardId = $row['standard_id'];
            $row['item_count'] = Db::table('subject_item_standard')->where(['subject_id'=>$subjectId, 'standard_id'=>$standardId])->count();
            //原始分
            $minWeight = $row['statistic_weight_min'];
            $maxWeight = $row['statistic_weight_max'];
            $row['weight_min_max'] = $minWeight . ' - ' . $maxWeight;
            if($row['standard_weight_min'] !== null && $row['standard_weight_max'] !== null){
                //设置了标准分转换
                $row['standard_weight_min_max'] = $row['standard_weight_min'] . ' - ' . $row['standard_weight_max'];
            }else{
                $row['standard_weight_min_max'] = null;
            }
        }
        if($wholeFlag){
            //---整体---
            $subject = Db::table('subject')->where('id', $subjectId)
                ->field('items, statistic_weight_min, statistic_weight_max, standard_weight_min, standard_weight_max')->find();
            if($subject){
                array_unshift($rows, ['standard_id'=>0, 
                    'latitude'=>Defs::SUBJECT_WHOLE_STANDARD, 
                    'item_count'=>$subject['items'], 
                    'weight_min_max'=>$subject['statistic_weight_min'] . ' - ' . $subject['statistic_weight_max'], 
                    'standard_weight_min_max'=>($subject['standard_weight_min'] !== null && $subject['standard_weight_max'] !== null)?($subject['standard_weight_min'] . ' - ' . $subject['standard_weight_max']):null
                ]);
            }
        }
        return $rows;
    }
    public function getSubjectStandard($id){
        $standard = Db::table('subject_standard')->where('id', $id)->field(true)->find();
        return $standard;
    }
    public function saveSubjectStandard($subjectId, $standardId, $formData){
        if(empty($standardId)){
            //新增
            $formData['subject_id'] = $subjectId;
            Db::table('subject_standard')->insert($formData);
        }else{
            //修改
            Db::table('subject_standard')->where(['id' => $standardId])->update($formData);
            Db::table('subject_standard_latitude')->where(['standard_id'=>$standardId])->update(['latitude'=>$formData['latitude']]);
        }
    }
    public function removeSubjectStandard($subjectId, $standardId){
        Db::table('subject_standard')->where(['id' => $standardId])->delete();
        //必须删除
        Db::table('subject_item_standard')->where('standard_id', $standardId)->delete();
        Db::table('subject_standard_latitude')->where('standard_id', $standardId)->delete();
        $this->updateSubjectStandardMinMax($subjectId);
    }
    public function saveSubject($id, $formData){
        if(empty($id)){
            //新增
            $model = new SubjectModel();
            $formData['sn'] = generateSubjectSn();
        }else{
            //修改
            $model = SubjectModel::get($id);
            if(!$model){
                wexception('无法找到该量表');
            }
            $originals = Db::table('subject')->where(['id'=>$id])->field(true)->find();
        }
        $formData['uni_app'] = $formData['uni_app']??0;
        $formData['modify_time'] = date('Y-m-d H:i:s');

        //自动生成,量表图片
        $imageUrl = autoGenerateImage($formData['name'], $formData['image_url']);
        if($imageUrl){
            $formData['image_url'] = $imageUrl;
        }
    
        //自动生成,轮播图
        /*
        $imageUrl = autoGenerateBannerImage($formData['name'], $formData['banner_img']);
        if($imageUrl){
            $formData['banner_img'] = $imageUrl;
        }*/
        
        $model->data($formData);
        $model->allowField(true)->save();

        if(empty($id)) {
            //新增
            $subjectId = $model->id;
            //操作日志
            $subjectName = Db::table('subject')->where(['id' => $subjectId])->value('name');
            OperationLogs::I()->subjectLog("新增量表 - {$subjectName}", beautifyLogArray($formData, [], 'subject'), 
                OperationLogs::OPT_ADD_TYPE, 
                $subjectId);
        }else{
            //修改
            $subjectId = $id;
            //操作日志
            $subjectName = Db::table('subject')->where(['id' => $id])->value('name');
            OperationLogs::I()->subjectLog("修改量表 -  {$subjectName}", beautifyLogArray($formData, $originals, 'subject'), 
                OperationLogs::OPT_UPDATE_TYPE, 
                $subjectId);
        }
        //更新分类
        $categoryIds = [];
        if($formData['category_ids']){
            $categoryIds = explode(',', $formData['category_ids']);
        }
        //清理已有的
        if($categoryIds){
            Db::table('subject_category_relate')->where(['subject_id'=>$subjectId, 'category_id'=>['not in', $categoryIds]])->delete();
        }else{
            Db::table('subject_category_relate')->where(['subject_id'=>$subjectId])->delete();
        }
        //新增
        foreach($categoryIds as $categoryId){
            $bExist = Db::table('subject_category_relate')->where(['subject_id'=>$subjectId, 'category_id'=>$categoryId])->find();
            if(!$bExist){
                Db::table('subject_category_relate')->insert([
                    'subject_id'=>$subjectId,
                    'category_id'=>$categoryId
                ]);
            }
        }
    }
    public function setLabel($subjectId, $label, $action){
        $subject = Db::table('subject')->where(['id'=>$subjectId])
            ->field('label, image_url, banner_img')
            ->find();
        if(empty($subject)){
            wexception('无法找到该量表');
        }
        $value = $subject['label'];
        $value = $value ? explode(',',$value) : [];
        if ($action == 'true' || $action == '1') {
            //新增
            if($label == 'banner'){
                //轮播
                if(empty($subject['image_url']) && empty($subject['banner_img'])){
                    wexception("设为轮播，量表图片不能为空");
                }
            }
            $value[] = $label;
        } else {
            //删除
            $value = array_filter($value, function($v) use ($label) {
                return $v != $label;
            });
        }
        Db::table('subject')->where(['id'=>$subjectId])
            ->setField('label', join(',',$value));
    }
    public function qrcode($id){
        $subject = $this->getSubject($id);
        if(!$subject){
            wexception('无法找到该量表');
        }
        //生成
        /*
        if ($subject['qrcode']) {
            return;
        }*/
        if(!systemSetting('WX_OFFICE_ACCOUNT_APP_ID')){
            wexception("生成失败：未配置公众号参数");
        }
        //更新微信配置
        wxPaySetting();
        $app = \EasyWeChat\Factory::officialAccount(config('wx.official_account'));
        $scene_id = 'test_id_' . $id;
        try {
            $res = $app->qrcode->forever($scene_id);
            if($res){
                Log::notice("subject qrcode return " . var_export($res, true));
            }
            if(!$res || !isset($res['ticket'])){
                exception("接口返回失败, " . var_export($res, true));
            }
            $url = $app->qrcode->url($res['ticket']);
        } catch (\Exception $e) {
            wexception('生成失败：'.$e->getMessage());
        }
        $path = '/qrcode/' . $scene_id . '.jpg';
        $result = file_put_contents(SITE_DIR . $path, file_get_contents($url)); // 写入文件
        if(!$result){
            wexception('写入图像文件失败');
        }
        Db::table('subject')->where(['id' => $id])->setField('qrcode', $path);
        return $path;
    }
    public function remove($id){
        $subject = $this->getSubject($id);
        if(!$subject){
            wexception('无法找到该量表');
        }
        //主表
        Db::table('subject')->where(['id' => $id])->setField('delete_flag', '1');
        //操作日志
        OperationLogs::I()->subjectLog('删除量表', $subject['name'], OperationLogs::OPT_DELETE_TYPE, $id);

    }
    public function restore($id){
        $subject = $this->getSubject($id);
        if(!$subject){
            wexception('无法找到该量表');
        }
        Db::table('subject')->where(['id' => $id])->setField('delete_flag', '0');
        //操作日志
        OperationLogs::I()->subjectLog('恢复量表', $subject['name'], OperationLogs::OPT_RESTORE_TYPE, $id);
    }
    public function removeForce($id){
        $subject = $this->getSubject($id);
        if(!$subject){
            wexception('无法找到该量表');
        }
        $subjectCb = Db::table('subject_combination')->where([['exp', Db::raw("FIND_IN_SET({$id}, subjects)")]])->find();
        $subjectSurvey = Db::table('survey')->where([['exp', Db::raw("FIND_IN_SET({$id}, subjects)")]])->find();
        if($subjectCb || $subjectSurvey){
            wexception("该量表关联组合量表/普查，不能删除");
        }
        $goods = Db::table('dian_goods')->where(['subject_id'=>$id])->find();
        if($goods){
            wexception("已发布电商产品，不能删除");
        }
        Db::table('uni_app_orders')->where('subject_id', $id)->delete();
        Db::table('subject_item')->where('subject_id', $id)->delete();
        Db::table('subject_item_standard')->where('subject_id', $id)->delete();
        Db::table('subject_standard')->where('subject_id', $id)->delete();
        Db::table('subject_standard_latitude')->where('subject_id', $id)->delete();
        Db::table('subject_category_relate')->where('subject_id', $id)->delete();
        Db::table('subject_collect')->where('subject_id', $id)->delete();
        Db::table('subject_order')->where('subject_id', $id)->delete();
        Db::table('subject')->where('id', $id)->delete();
        //操作日志
        OperationLogs::I()->subjectLog('硬删除量表', $subject['name'], OperationLogs::OPT_DELETE_TYPE, $id);
    }
    public function saveSubjectReport($id, $formData){
        $model = SubjectModel::get($id);
        if(!$model){
            exception('无法找到该量表');
        }
        $originals = Db::table('subject')->where(['id'=>$id])->field(true)->find();
        //报告组成
        if(empty($formData['report_elements'])){
            $formData['report_elements'] = '';
        }else{
            $formData['report_elements'] = implode(',', $formData['report_elements']);
        }
        $model->data($formData);
        $result = $model->allowField(true)->save();
        if($result){
            //操作日志
            OperationLogs::I()->subjectLog("修改量表报告 - {$originals['name']}", 
                beautifyLogArray($formData, $originals, 'subject'), 
                OperationLogs::OPT_UPDATE_TYPE, 
                $id
            );
        }
    }
    public function updateSubjectStandardMinMax($subjectId){
        $items = Db::table('subject_item')->where('subject_id', $subjectId)
            ->column('id, type, weight_1,weight_2,weight_3,weight_4,weight_5,weight_6,weight_7,weight_8,weight_9,weight_10,weight_11,weight_12');
        $itemIds = array_keys($items);
        //整体///////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        $itemWeights = [];
        foreach($items as $item){
            $itemWeight = [];
            $i = 1;
            while($i<=12){
                $field = 'weight_' . $i;
                if($item[$field] === null){
                    break;
                }
                //分数
                $itemWeight[] = round($item[$field]/100, 2);
                $i++;
            }
            if(empty($itemWeight)){
                continue;
            }
            $itemWeights[] = $itemWeight;
        }
        $points = $this->calculatePointsDirect($itemWeights);
        list($weightMin, $weightMax) = $points;
        //更新量表的题目总数
        Db::table('subject')->where(['id'=>$subjectId])->update(['items'=>count($itemIds)]);
        //分数最小, 分数最大
        Db::table('subject')->where(['id'=>$subjectId])->update(['statistic_weight_min'=>$weightMin, 'statistic_weight_max'=>$weightMax]);
        //维度////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        $latitudes = Db::table('subject_standard')->where('subject_id', $subjectId)->order('sort asc, id asc')->column('latitude', 'id');
        foreach($latitudes as $standardId=>$latitude){
            //提取数据
            $itemWeights = [];
            $records = Db::table('subject_item_standard')->where(['subject_id'=>$subjectId, 'standard_id'=>$standardId, 'item_id'=>['in', $itemIds]])
                ->field('item_id')
                ->select();
            foreach($records as $record){
                $itemId = $record['item_id'];
                $itemWeight = [];
                $i = 1;
                while($i<=12){
                    $field = 'weight_' . $i;
                    if($items[$itemId][$field] === null){
                        break;
                    }
                    //分数
                    $itemWeight[] = round($items[$itemId][$field]/100, 2);
                    $i++;
                }
                if(empty($itemWeight)){
                    continue;
                }
                if($items[$itemId]['type'] == Defs::QUESTION_RADIO){
                    //单选
                }else if($items[$itemId]['type'] == Defs::QUESTION_CHECKBOX){
                    //多选
                    $itemWeight[] = array_sum($itemWeight);//最大值为所有答案的权重总和
                }
                $itemWeights[] = $itemWeight;
            }
            //计算所有可能的分数
            if(empty($itemWeights)){
                //该维度没有配置任何分数
                Db::table('subject_standard')->where(['subject_id'=>$subjectId, 'id'=>$standardId])->update(['statistic_weight_min'=>0, 'statistic_weight_max'=>0]);
                continue;
            }
            $points = $this->calculatePointsDirect($itemWeights);
            list($weightMin, $weightMax) = $points;
            //更新
            Db::table('subject_standard')->where(['subject_id'=>$subjectId, 'id'=>$standardId])->update(['statistic_weight_min'=>$weightMin, 'statistic_weight_max'=>$weightMax]);
        }
    }
    /*******************************************************************************************************************/
    protected function calculatePointsDirect($itemWeights){
        $pointMin = 0;
        $pointMax = 0;
        foreach($itemWeights as $itemWeight){
            if(empty($itemWeight)){
                continue;
            }
            $pointMin += min($itemWeight);
            $pointMax += max($itemWeight);
        }
        return [$pointMin, $pointMax];
    }
    /******************************************************************************************************************/
    public function loadLatitudes($subjectId, $standardId){
        $rows = Db::table('subject_standard_latitude')->where(['subject_id'=>$subjectId, 'standard_id'=>$standardId])
            ->order('standard_id asc')
            ->field('*')
            ->select();
        foreach($rows as &$row){
            $expression = $row['expression'];
            $row['expression'] = convertSubjectExpression($expression);
            $row['stand_desc'] = ellipsisString($row['stand_desc'], 32);
            $row['remark'] = ellipsisString($row['remark'], 32);
        }
        return $rows;
    }
    public function getLatitude($id){
        $latitude = Db::table('subject_standard_latitude')->where('id', $id)->field(true)->find();
        return $latitude;
    }
    /**
     * convertExpressionJson2Value
     *
     * {"op":"and","children":[
            {"field":"${TW}","op":"=","value":"1"},
            {"field":"${TW}","op":"=","value":"2"},
            {"op":"or","value":"","children":[{"field":"${AW}","op":"=","value":"10"}]}
        ]}
     * @param  mixed $obj
     * @return void
     */
    protected function convertExpressionJson2Value($obj, $expression){
        $operator = '&&';//default and
        if($obj['op'] == 'or'){
            $operator = '||';
        }
        foreach($obj['children'] as $index=>$objChild){
            if(isset($objChild['field']) && $objChild['field'] && isset($objChild['op']) && $objChild['op'] && isset($objChild['value'])){
                //条件
                $expression .= $objChild['field'];
                $expression .= $objChild['op'];
                $expression .= $objChild['value'];
                $expression .= $operator;
                continue;
            }
            if(isset($objChild['op']) && isset($objChild['children']) && $objChild['children']){
                $expression .= '(';
                $expression = $this->convertExpressionJson2Value($objChild, $expression);
                $expression .= ')';
                $expression .= $operator;
            }
        }
        $expression = rtrim($expression, $operator);
        return $expression;
    }
    public function saveLatitude($subjectId, $standardId, $id, $formData){
        //数据库保存原始表达式字符串
        $formData['expression_json'] = htmlspecialchars_decode($formData['expression_json']);
        $expression = $this->convertExpressionJson2Value(json_decode($formData['expression_json'], true), '');
        $formData['expression'] = $expression;
        $formData['subject_id'] = $subjectId;
        $formData['standard_id'] = $standardId;
        if($standardId == 0){
            $formData['latitude'] = Defs::SUBJECT_WHOLE_STANDARD;
        }else {
            $latitude = Db::table('subject_standard')->where(['id' => $standardId])->value('latitude');
            if($latitude === null){
                wexception('无法找到所属的维度');
            }
            $formData['latitude'] = $latitude;
        }
        if(empty($id)){
            //新增
            Db::table('subject_standard_latitude')->insert($formData);
        }else{
            //修改
            Db::table('subject_standard_latitude')->where('id', $id)->update($formData);
        }
    }
    public function removeLatitude($id){
        Db::table('subject_standard_latitude')->where(['id'=>$id])->delete();
    }
    /******************************************************************************************************************/
    public function loadSubjectItems($subjectId){
        $rows = [];
        //维度, 权重
        //$standards = Db::table('subject_standard')->where('subject_id', $subjectId)->field('id as standard_id, latitude')->select();
        $items = Db::table('subject_item')->where(['subject_id'=>$subjectId])->field(true)->order('sort asc, id asc')->select();
        foreach($items as $index=>$item){
            //题目
            $row = [
                'id'=>$item['id'],
                'item_option'=>($index+1) . '. ' . strip_tags($item['item']),
                'children'=>[],
                //'iconCls'=>'fa fa-caret-down',
                'type'=>$item['type'],//1-单选，2-多选
                'sort'=>$item['sort'],//排序
                'tag'=>$item['tag']
                //'image'=>generateThumbnailUrl($item['image'], 100, '/static/img/dot.png')
            ];
            if($item['item_2']){
                $row['item_option'] .= '; ';
                $row['item_option'] .= strip_tags($item['item_2']);
            }
            if($item['image']){
                $row['image'] = '<img class="my-1" src="' . generateThumbnailUrl($item['image'], 100, '/static/img/dot.png') . '" style="max-width:100px;">';
            }
            //维度因子
            /*
            $subjectItemStandards = Db::table('subject_item_standard')->where(['subject_id'=>$subjectId, 'item_id'=>$item['id']])->column('*', 'standard_id');
            foreach($standards as $standard){
                if(isset($subjectItemStandards[$standard['standard_id']])) {
                    $row['standard_' . $standard['standard_id']] = 1;
                }
            }*/
            $latitudes = Db::table('subject_item_standard')->alias('SIS')->join('subject_standard SS', 'SIS.standard_id=SS.id')
                ->where(['SIS.subject_id'=>$subjectId, 'SIS.item_id'=>$item['id']])
                ->column('SS.latitude');
            $row['standards'] = implode(', ', $latitudes);
            //答案
            $optionIndex = 1;
            while($optionIndex<=12){
                $optionField = 'option_' . $optionIndex;
                $weightField = 'weight_' . $optionIndex;
                $natureField = 'nature_' . $optionIndex;
                $imageField = 'image_' . $optionIndex;
                if(empty($item[$optionField]) && empty($item[$imageField])){
                    //中止
                    break;
                }
                $option = [
                    'id'=>$item['id'] . '_' . $optionIndex,
                    'item_option'=>strip_tags($item[$optionField]),
                    'weight'=>round($item[$weightField]/100, 2),
                    'nature'=>$item[$natureField],
                    //'iconCls'=>'fa fa-caret-right',
                    //'image'=>generateThumbnailUrl($item[$imageField], 100, '/static/img/dot.png')
                ];
                if($item[$imageField]){
                    $option['image'] = '<img class="my-1" src="' . generateThumbnailUrl($item[$imageField], 100, '/static/img/dot.png') . '" style="max-width:100px;">';
                }
                $row['children'][] = $option;
                $optionIndex++;
            }
            ////////////////////////////////////////////////////////////////////////////////////////////////////////////
            $rows[] = $row;
        }
        return $rows;
    }
    public function getSubjectItem($subjectId, $itemId){
        $item = Db::table('subject_item')->where(['id' => $itemId])->field(true)->find();
        if(!$item) return null;
        $index = 1;
        while($index<=12){
            $optionField = 'option_' . $index;
            $imageField = 'image_' . $index;
            if(empty(trim($item[$optionField])) && empty(trim($item[$imageField]))){
                $item['weight_' . $index] = '';
                $item['nature_' . $index] = 0;
            }else{
                $item['weight_' . $index] = round($item['weight_' . $index]/100, 2);
            }
            $index++;
        }
        //维度
        $standardIds = Db::table('subject_item_standard')->where(['subject_id'=>$subjectId, 'item_id'=>$itemId])->column('standard_id');
        if(!$standardIds) $standardIds = [];
        $item['standards'] = $standardIds;
        return $item;
    }
    public function saveSubjectItem($subjectId, $itemId, $formData, $formOptionData, $standardIds){
        $formOptionDataSanitized = [];
        if($formData['type'] == Defs::QUESTION_TEXT){
            //填写
            $standardIds = [];
            $index = 1;
            while ($index <= 12) {
                //清空
                $formOptionDataSanitized['option_' . $index] = '';
                $formOptionDataSanitized['image_' . $index] = '';
                $formOptionDataSanitized['weight_' . $index] = null;
                $formOptionDataSanitized['nature_' . $index] = null;
                $index++;
            }
        }else {
            $index = 1;
            $indexSanitized = 1;
            while ($index <= 12) {
                $optionField = 'option_' . $index;
                $imageField = 'image_' . $index;
                $weightField = 'weight_' . $index;
                $natureField = 'nature_' . $index;
                if ((isset($formOptionData[$optionField]) && trim($formOptionData[$optionField]))
                    || isset($formOptionData[$imageField]) && trim($formOptionData[$imageField])) {
                    $formOptionDataSanitized['option_' . $indexSanitized] = $formOptionData[$optionField];
                    $formOptionDataSanitized['image_' . $indexSanitized] = $formOptionData[$imageField];
                    //乘以100,兼容分数为浮点型
                    $formOptionDataSanitized['weight_' . $indexSanitized] = empty($formOptionData[$weightField]) ? 0 : $formOptionData[$weightField]*100;
                    $formOptionDataSanitized['nature_' . $indexSanitized] = $formOptionData[$natureField];
                    $indexSanitized++;
                }
                $index++;
            }
            //补充剩余的位置
            while ($indexSanitized <= 12) {
                $formOptionDataSanitized['option_' . $indexSanitized] = '';
                $formOptionDataSanitized['image_' . $indexSanitized] = '';
                $formOptionDataSanitized['weight_' . $indexSanitized] = null;
                $formOptionDataSanitized['nature_' . $indexSanitized] = null;
                $indexSanitized++;
            }
        }
        $subject = Db::table('subject')->where(['id'=>$subjectId])->field('name')->find();
        if(empty($subject)){
            wexception("无法找到对应的量表");
        }
        if(empty($itemId)){
            //增加
            $formData['subject_id'] = $subjectId;
            $itemId = Db::table('subject_item')->insertGetId($formData);
            Db::table('subject_item')->where(['id'=>$itemId])->update($formOptionDataSanitized);
            Db::table('subject')->where(['id'=>$subjectId])->setInc('item_version');
            //操作日志
            OperationLogs::I()->subjectLog("增加量表项目 - {$subject['name']}", 
                $formData['item'], 
                OperationLogs::OPT_UPDATE_TYPE, 
                $subjectId
            );
        }else{
            //修改
            $subjectItem = Db::table('subject_item')->where(['id' => $itemId])->find();
            if(empty($subjectItem)){
                wexception("无法找到对应的量表项目");
            }
            $updatedCount = Db::table('subject_item')->where(['id'=>$itemId])->update(array_merge($formData, $formOptionDataSanitized));
            if($updatedCount){
                Db::table('subject')->where(['id'=>$subjectId])->setInc('item_version');
                //操作日志
                OperationLogs::I()->subjectLog("修改量表项目 - {$subject['name']}", 
                    $subjectItem['item'], 
                    OperationLogs::OPT_UPDATE_TYPE, 
                    $subjectId
                );
            }
        }
        //维度因子
        $standardIdsDb = Db::table('subject_item_standard')->where(['subject_id'=>$subjectId, 'item_id'=>$itemId])->column('standard_id');
        $standardsAdd = array_diff($standardIds, $standardIdsDb);
        foreach($standardsAdd as $standardId){
            Db::table('subject_item_standard')->insert([
                'subject_id'=>$subjectId,
                'item_id'=>$itemId,
                'standard_id'=>$standardId
            ]);
        }
        $standardsDel = array_diff($standardIdsDb, $standardIds);
        foreach($standardsDel as $standardId){
            Db::table('subject_item_standard')->where(['subject_id'=>$subjectId, 'item_id'=>$itemId, 'standard_id'=>$standardId])->delete();
        }
        //刷新原始分和标准分的映射
        $this->updateSubjectStandardMinMax($subjectId);
    }
    public function removeSubjectItem($subjectId, $itemId){
        $subject = Db::table('subject')->where(['id'=>$subjectId])->field('name')->find();
        if(empty($subject)){
            wexception("无法找到对应的量表");
        }
        $subjectItem = Db::table('subject_item')->where(['id'=>$itemId])->field(true)->find();
        if(empty($subjectItem)){
            wexception("无法找到对应的量表项目");
        }

        Db::table('subject_item')->where(['id'=>$itemId])->delete();
        Db::table('subject_item_standard')->where(['item_id'=>$itemId])->delete();
        Db::table('subject')->where(['id'=>$subjectId])->setInc('item_version');
        //刷新原始分和标准分的映射
        $this->updateSubjectStandardMinMax($subjectId);
        //操作日志
        OperationLogs::I()->subjectLog("删除量表项目 - {$subject['name']}", 
            $subjectItem['item'], 
            OperationLogs::OPT_UPDATE_TYPE, 
            $subjectId
        );
    }    
    /**
     * 保存调查题目
     *
     * @param  mixed $subjectId
     * @param  mixed $tag
     * @return void
     */
    public function addTagItem($subjectId, $tag){
        if(!isset(Defs::SUBJECT_ITEM_TAG_DEFS[$tag])){
            wexception("tag参数非法");
        }
        $subject = Db::table('subject')->where(['id'=>$subjectId])->field('name')->find();
        if(empty($subject)){
            wexception("无法找到对应的量表");
        }
        if($tag == Defs::SUBJECT_ITEM_TAG_SEX){
            //性别
            $formData = [
                'subject_id'=>$subjectId,
                'item'=>'您的性别?',
                'type'=>Defs::QUESTION_RADIO,
                'option_1'=>'男',
                'option_2'=>'女',
                'weight_1'=>0,
                'weight_2'=>0,
                'image_1'=>'/static/img/man.png',
                'image_2'=>'/static/img/woman.png',
                'nature_1'=>0,
                'nature_2'=>0,
                'sort'=>0,//排在最前
                'tag'=>Defs::SUBJECT_ITEM_TAG_SEX
            ];
        }else if($tag == Defs::SUBJECT_ITEM_TAG_AGE){
            //年龄
            $formData = [
                'subject_id'=>$subjectId,
                'item'=>'您的年龄?',
                'type'=>Defs::QUESTION_TEXT,
                'sort'=>0,//排在最前
                'tag'=>Defs::SUBJECT_ITEM_TAG_AGE
            ];
        }
        $itemId = Db::table('subject_item')->insertGetId($formData);
        Db::table('subject')->where(['id'=>$subjectId])->setInc('item_version');
        //刷新原始分和标准分的映射
        $this->updateSubjectStandardMinMax($subjectId);
        //操作日志
        OperationLogs::I()->subjectLog("增加量表项目 - {$subject['name']}", 
            $formData['item'], 
            OperationLogs::OPT_UPDATE_TYPE, 
            $subjectId
        );
    }    
    /**
     * 原始分转化为标准分，如果转换失败，则返回原始分
     *
     * @param  mixed $statistic_weight_min
     * @return boolean, true:转换标准分成功, false:失败，不支持标准分
     */
    protected function convertOriginalToStandard($statistic_weight_min,
                                                    $statistic_weight_max,
                                                    $standard_weight_min,
                                                    $standard_weight_max,
                                                    &$weight
                                                    ){
        if($standard_weight_min !== null && 
            $standard_weight_max !== null &&
            $statistic_weight_max &&
            $standard_weight_max &&
            $statistic_weight_max > $statistic_weight_min &&
            $standard_weight_max > $standard_weight_min){
                $scale = ($standard_weight_max - $standard_weight_min)/($statistic_weight_max - $statistic_weight_min);
                $weightStandard = round((($weight - $statistic_weight_min) * $scale + $standard_weight_min), 2);
                if($weightStandard > $standard_weight_max){
                    $weightStandard = $standard_weight_max;
                }
                $weight = $weightStandard;
                return true;
        }
        return false;
    }    
    /**
     * 检查是否要下载算法文件
     *
     * @param  mixed $subject
     * @return boolean
     */
    public function checkReportAlgo(&$subject){
        $fields = ['report_generator', 'custom_test', 'custom_answer', 'custom_answer_prev', 'custom_report'];
        $downloadAlgo = false;
        foreach($fields as $field){
            if(empty($subject[$field])){
                continue;
            }
            if(strpos($subject[$field], ':') === false){
                $file = ROOT_PATH . "report" . DS . "algo" . DS . "Ai.php";
            }else{
                list($class, $method) = explode(':', $subject[$field]);
                if($field == 'report_generator'){
                    $file = ROOT_PATH . "report" . DS . "algo" . DS . basename($class) . ".php";
                }else{
                    $file = ROOT_PATH . "report" . DS . "test" . DS . basename($class) . ".php";
                }
            }
            if(!file_exists($file)){
                $downloadAlgo = true;
                break;
            }
        }
        if($downloadAlgo){
            logEvent("无法找到生成报告的算法文件, {$file}", EventLogsService::eSeverityError);
            try{
                $this->downloadReportAlgo();
            }catch(WException $e){
                logEvent("下载生成报告的算法文件失败, exception: " . $e->getMessage(), EventLogsService::eSeverityError);
                return false;
            }
        }
        return true;
    }
    /**
     * @param $subjectId
     * @param $itemOptions 以item id为健的数组，值格式为['type'=>1, 'value'=>1或[1,2]],type为单选，多选，填写类型， 多选时value为数组，其他情况为值
     * @param bool|true $returnMatched
     * @return array
     */
    public function generateTestResult($subjectId, $itemOptions){
        if(empty($itemOptions)){
            return [];
        }
        $subject = Db::table('subject')->where('id', $subjectId)
            ->field('sn, statistic_weight_min, statistic_weight_max, standard_weight_min, standard_weight_max, report_generator, custom_test, custom_answer, custom_answer_prev, custom_report')
            ->find();
        if(empty($subject)){
            return [];
        }
        if(!$this->checkReportAlgo($subject)){
            return [];
        }
        if($subject['report_generator']){
            if(strpos($subject['report_generator'], ':') === false){
                $reporter = new AiAlgo;
                return call_user_func([$reporter, $subject['report_generator']], $subjectId, $itemOptions);
            }else{
                list($class, $method) = explode(':', $subject['report_generator']);
                return call_user_func([new $class(), $method], $subjectId, $itemOptions);
            }
        }
        //题目
        $subjectItems = Db::table('subject_item')->where('subject_id', $subjectId)
            ->order('sort asc')
            ->column('id, 
                type,
                weight_1,
                weight_2,
                weight_3,
                weight_4,
                weight_5,
                weight_6,
                weight_7,
                weight_8,
                weight_9,
                weight_10,
                weight_11,
                weight_12,
                nature_1,
                nature_2,
                nature_3,
                nature_4,
                nature_5,
                nature_6,
                nature_7,
                nature_8,
                nature_9,
                nature_10,
                nature_11,
                nature_12,
                tag');
        if(empty($subjectItems)){
            return [];
        }
        //维度因子
        $standards = [];
        $standards = Db::table('subject_standard')->where('subject_id', $subjectId)
            ->field('id as standard_id, latitude, 
                statistic_weight_min, statistic_weight_max, standard_weight_min, standard_weight_max')
            ->order('sort asc, id asc')
            ->select();
        //---整体---
        array_unshift($standards, [
            'standard_id'=>0,
            'latitude'=>Defs::SUBJECT_WHOLE_STANDARD,
            'statistic_weight_min'=>$subject['statistic_weight_min'],
            'statistic_weight_max'=>$subject['statistic_weight_max'],
            'standard_weight_min'=>$subject['standard_weight_min'],
            'standard_weight_max'=>$subject['standard_weight_max'],
        ]);
        $rows = [];
        foreach($standards as $standard){
            $standardId = $standard['standard_id'];
            $latitudeText = $standard['latitude'];
            //结果定义
            $latitudes = Db::table('subject_standard_latitude')
                ->where(['subject_id'=>$subjectId, 'standard_id'=>$standardId])
                ->field(true)
                ->select();
            if(empty($latitudes) && $standardId == 0){
                //没有解读定义，---整体---维度忽略
                continue;
            }
            //原始分
            $totalWeight = 0;//总分
            $totalWeightMax = 0;//最大分
            $totalWeightMin = 0;//最小值
            $averageWeight = 0;//平均分
            $averageWeightMax = 0;//最大平均分
            $averageWeightMin = 0;//最小平均分
            //标准分
            $totalWeightStandard = null;//总分
            $totalWeightMaxStandard = null;//最大分
            $totalWeightMinStandard = null;//最小分
            $averageWeightStandard = null;//平均分
            $averageWeightMaxStandard = null;//最大平均分
            $averageWeightMinStandard = null;//最小平均分

            $positiveItemCount = 0;//阳性项目数
            $negativeItemCount = 0;//阴性项目数

            //原始分
            $totalPositiveWeight = 0;
            $positiveAverageWeight = 0;//阳性项目平均分
            //标准分
            $totalPositiveWeightStandard = null;
            $positiveAverageWeightStandard = null;//阳性项目平均分
            //项目分数分布数量
            $weightDistribution = [];

            $warningLevel  = Defs::MEASURE_WARNING_UNKOWN_LEVEL;
            //该维度因子下的项目
            if($standardId == 0){
                //---整体---
                $subjectItemIds = array_keys($subjectItems);
            }else{
                $subjectItemIds = Db::table('subject_item_standard')
                    ->where(['subject_id' => $subjectId, 'standard_id' => $standardId])->column('item_id');
                if(!$subjectItemIds){
                    $subjectItemIds = [];
                }
            }
            if(empty($subjectItemIds)){
                //该维度下没有测评项目，do nothing
            }
            $itemCount = 0;
            foreach ($itemOptions as $itemId => $itemOption) {
                $itemType = $itemOption['type'];
                $optionIndex = $itemOption['value'];
                if(!isset($subjectItems[$itemId])){
                    //该item已经删除
                    continue;
                }
                if($subjectItems[$itemId]['tag'] != 'none'){
                    //标签项目
                    continue;
                }
                if(!in_array($itemId, $subjectItemIds)){
                    //该item不在该维度内
                    continue;
                }
                if($itemType == Defs::QUESTION_TEXT){
                    //文本填写
                    continue;
                }
                if(is_array($optionIndex)){
                    //多选
                    $itemWeight = 0;
                    foreach($optionIndex as $optionIndexOne){
                        $weightField = 'weight_' . $optionIndexOne;
                        if(isset($subjectItems[$itemId][$weightField])) {
                            //除以100，转化为真实分数
                            $itemWeight += round($subjectItems[$itemId][$weightField]/100, 2);
                        }
                    }
                    $totalWeight += $itemWeight;
                    //分数分布
                    if(isset($weightDistribution[strval($itemWeight)])){
                        $weightDistribution[strval($itemWeight)]++;
                    }else{
                        $weightDistribution[strval($itemWeight)] = 1;
                    }
                    //阳性
                    foreach($optionIndex as $optionIndexOne) {
                        $natureField = 'nature_' . $optionIndexOne;
                        if(!isset($subjectItems[$itemId][$natureField])){
                            continue;
                        }
                        $positiveItemCount += ($subjectItems[$itemId][$natureField] == Defs::SUBJECT_ITEM_OPTION_NATURE_POSITIVE) ? 1 : 0;
                        $negativeItemCount += ($subjectItems[$itemId][$natureField] == Defs::SUBJECT_ITEM_OPTION_NATURE_NEGATIVE) ? 1 : 0;
                        if ($subjectItems[$itemId][$natureField] == Defs::SUBJECT_ITEM_OPTION_NATURE_POSITIVE) {
                            //阳性
                            $totalPositiveWeight += round($subjectItems[$itemId]['weight_' . $optionIndexOne]/100, 2);
                        }
                    }
                }else {
                    //单选
                    $weightField = 'weight_' . $optionIndex;
                    if(isset($subjectItems[$itemId][$weightField])) {
                        //除以100，转化为真实分数
                        $itemWeight = round($subjectItems[$itemId][$weightField]/100, 2);
                        $totalWeight += $itemWeight;
                        //分数分布
                        if(isset($weightDistribution[strval($itemWeight)])){
                            $weightDistribution[strval($itemWeight)]++;
                        }else{
                            $weightDistribution[strval($itemWeight)] = 1;
                        }
                    }
                    //阳性
                    $natureField = 'nature_' . $optionIndex;
                    if(isset($subjectItems[$itemId][$natureField])) {
                        $positiveItemCount += ($subjectItems[$itemId][$natureField] == Defs::SUBJECT_ITEM_OPTION_NATURE_POSITIVE) ? 1 : 0;
                        $negativeItemCount += ($subjectItems[$itemId][$natureField] == Defs::SUBJECT_ITEM_OPTION_NATURE_NEGATIVE) ? 1 : 0;
                        if ($subjectItems[$itemId][$natureField] == Defs::SUBJECT_ITEM_OPTION_NATURE_POSITIVE) {
                            //阳性
                            $totalPositiveWeight += round($subjectItems[$itemId][$weightField]/100, 2);
                        }
                    }
                }
                $itemCount++;
            }
            //向$weightDistribution补充默认数据, 只支持0-6权重的分布统计
            $i = 0;
            while($i<=6){
                if(!isset($weightDistribution[strval($i)])){
                    $weightDistribution[strval($i)] = 0;
                }
                $i++;
            }
            if($itemCount == 0){
                //该维度因子下无题目
                //continue;
            }
            if($itemCount > 0){
                //该维度因子下无题目，则保持默认值
                $totalWeightMax = $standard['statistic_weight_max'];
                $totalWeightMin = $standard['statistic_weight_min'];
                //平均分
                $averageWeight = round($totalWeight / $itemCount, 2);
                $averageWeightMax = round($totalWeightMax / $itemCount, 2);
                $averageWeightMin = round($totalWeightMin / $itemCount, 2);
                
                //转换为标准分
                $tempWeight = $totalWeight;
                $convertedResult = $this->convertOriginalToStandard($standard['statistic_weight_min'],
                    $standard['statistic_weight_max'],
                    $standard['standard_weight_min'],
                    $standard['standard_weight_max'],
                    $tempWeight);
                if($convertedResult){
                    //标准分
                    $totalWeightStandard = $tempWeight;
                    $totalWeightMaxStandard = $standard['standard_weight_max'];
                    $totalWeightMinStandard = $standard['standard_weight_min'];
                    
                    $averageWeightStandard = round($totalWeightStandard / $itemCount, 2);
                    $averageWeightMaxStandard = round($totalWeightMaxStandard / $itemCount, 2);
                    $averageWeightMinStandard = round($totalWeightMinStandard / $itemCount, 2);
                }else{
                    //没有设置标准分转化，则保持默认null
                }
                //阳性分析
                if($positiveItemCount){
                    //平均分
                    $positiveAverageWeight = round($totalPositiveWeight/$positiveItemCount, 2);
                    //转换为标准分
                    $tempWeight = $totalPositiveWeight;
                    $convertedResult = $this->convertOriginalToStandard($standard['statistic_weight_min'],
                        $standard['statistic_weight_max'],
                        $standard['standard_weight_min'],
                        $standard['standard_weight_max'],
                        $tempWeight);
                    //转换为标准分
                    if($convertedResult){
                        if($positiveItemCount){
                            $positiveAverageWeightStandard = round($tempWeight/$positiveItemCount, 2);
                        }else{
                            $positiveAverageWeightStandard = 0;
                        }
                    }else{
                        //没有设置标准分转化，则保持默认null
                    }
                }else{
                    //没有阳性项目，则$positiveAverageWeightStandard保持null
                }
            }
            //进行匹配,总分: ${TW}； 平均分: ${AW}； 阳性项目数: ${PIC}； 阴性项目数: ${NIC}； 阳性平均分: ${PAW}；
            $matchedExpressions = [];
            $matchedDescs = [];
            $matchedRemarks = [];
            $warningLevel = Defs::MEASURE_WARNING_UNKOWN_LEVEL;
            $matched = false;
            if($itemCount > 0){
                //该维度因子下无题目，则保持默认值
                foreach($latitudes as $latitude){
                    $weightType = $latitude['weight_type'];
                    if($weightType == Defs::LATITUDE_MEASURE_WEIGHT_STANDARD &&
                        $totalWeightStandard === null){
                        //标准分，不匹配
                            continue;
                    }
                    $expressionOriginal = $latitude['expression'];
                    $expression = preg_replace('/\s+/', '', $expressionOriginal);//去掉中间的空格
                    if($weightType == Defs::LATITUDE_MEASURE_WEIGHT_ORIGINAL){
                        //原始分
                        $expression = str_replace('${TW}', '$totalWeight', $expression);
                        $expression = str_replace('${AW}', '$averageWeight', $expression);
                        $expression = str_replace('${PAW}', '$positiveAverageWeight', $expression);
                        //项目分数分布
                        $i = 0;
                        while($i<=6){
                            $expression = str_replace('${WD' . $i . '}', '$weightDistribution[strval(' . $i . ')]', $expression);
                            $i++;
                        }
                    }else if($weightType == Defs::LATITUDE_MEASURE_WEIGHT_STANDARD){
                        //标准分
                        $expression = str_replace('${TW}', '$totalWeightStandard', $expression);
                        $expression = str_replace('${AW}', '$averageWeightStandard', $expression);
                        $expression = str_replace('${PAW}', '$positiveAverageWeightStandard', $expression);
                    }else{
                        continue;
                    }
                    $expression = str_replace('${PIC}', '$positiveItemCount', $expression);
                    $expression = str_replace('${NIC}', '$negativeItemCount', $expression);
                    
                    $expression = 'return ' . $expression . ';';
                    Log::notice("expression: {$expressionOriginal} -> {$expression}");
                    try{
                        $result = eval($expression);
                    }catch(\ParseError $e){
                        //表达式非法
                        $result = false;
                    }
                    if($result){
                        $matchedExpressions[] = $expressionOriginal;
                        $matchedDescs[] = $latitude['stand_desc'];
                        if($latitude['warning_level'] > $warningLevel){
                            $warningLevel = $latitude['warning_level'];
                        }
                        if(trim($latitude['remark'])){
                            $matchedRemarks[] = $latitude['remark'];
                        }
                        $matched = true;
                    }
                }
            }
            $rows[] = [
                'standard_id'=>$standardId,
                'latitude'=>$latitudeText,
                //'item_count'=>count($subjectItemIds),
                //原始分
                'total_weight'=>$totalWeight,
                'total_weight_max'=>$totalWeightMax,
                'total_weight_min'=>$totalWeightMin,                //maybe missing
                'average_weight'=>$averageWeight,
                'average_weight_max'=>$averageWeightMax,
                'average_weight_min'=>$averageWeightMin,            //maybe missing
                'positive_average_weight'=>$positiveAverageWeight,
                //项目分数分布
                'weight_distribution'=>$weightDistribution,
                //标准分,不存在则为null
                'total_weight_standard'=>$totalWeightStandard,
                'total_weight_max_standard'=>$totalWeightMaxStandard,
                'total_weight_min_standard'=>$totalWeightMinStandard,//maybe missing
                'average_weight_standard'=>$averageWeightStandard,
                'average_weight_max_standard'=>$averageWeightMaxStandard,
                'average_weight_min_standard'=>$averageWeightMinStandard,//maybe missing
                'positive_average_weight_standard'=>$positiveAverageWeightStandard,

                'item_count'=>$itemCount,                           //maybe missing
                'positive_item_count'=>$positiveItemCount,
                'negative_item_count'=>$negativeItemCount,
                'matched'=>$matched,                                //maybe missing
                'matched_expressions'=>$matchedExpressions,//匹配的表达式
                'matched_descs'=>$matchedDescs,//匹配的解读
                'matched_remarks'=>$matchedRemarks,//应对的建议
                'warning_level'=>$warningLevel
            ];
        }
        return $rows;
    }    
    /**
     * downloadReportAlgo
     *
     * @return void
     * @throws WException
     */
    public function downloadReportAlgo(){
        $reportLocation = ROOT_PATH . DS . 'report';
        $number = '';
        if(file_exists($reportLocation . DS . 'ver.php')){
            $verInfo = include_once $reportLocation . DS . "ver.php";
            $number = $verInfo['number'];
        }
        $downloadUrl = WzyerService::I()->apiFetchReportAlgo($number);
        if(empty($downloadUrl)){
            //无需升级
            return;
        }
        $localSaveFile = $reportLocation . DS . basename($downloadUrl);
        $content = file_get_contents($downloadUrl);
        if(empty($content)){
            wexception("下载算法文件失败");
        }
        $result = file_put_contents($localSaveFile, $content);
        if(!$result){
            wexception("算法文件写入失败");
        }
        //解压缩
        $zip = new \ZipArchive;
        if($zip->open($localSaveFile) === TRUE) {
            $zip->extractTo($reportLocation . DS);
            $zip->close();
            unlink($localSaveFile);
        }else{
            wexception("解压文件失败, {$localSaveFile}");
        }
    }    
    /**
     * importSubject
     *
     * @param  mixed $subjectId
     * @throws WException
     * @return void
     */
    public function importSubject($subjectId){
        $subjctData = WzyerService::I()->apiSubject($subjectId);
        $subject = $subjctData['subject'];
        $subjectItems = $subjctData['subjectItems'];
        $subjectStandards = $subjctData['subjectStandards'];
        $subjectStandardLatitudes = $subjctData['subjectStandardLatitudes'];
        $subjectItemStandards = $subjctData['subjectItemStandards'];
        //下载图片
        $subject['image_url'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['image_url']));
        $subject['banner_img'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['banner_img']));
        $subject['report_image1'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['report_image1']));
        $subject['report_image2'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['report_image2']));
        $subject['report_image3'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['report_image3']));
        $subject['report_image4'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['report_image4']));
        $subject['report_image5'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['report_image5']));
        $subject['report_image6'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['report_image6']));
        $subject['video_url'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['video_url']));
        $subject['audio_url'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subject['audio_url']));
        if($subject['report_demo_images']){
            $images = explode(',', $subject['report_demo_images']);
            $imagesLocal = [];
            foreach($images as $image){
                $imageLocal = downloadRemoteUploadFile(generateWzyerUploadFullUrl($image));
                if($imageLocal){
                    $imagesLocal[] = $imageLocal;
                }
            }
            $subject['report_demo_images'] = implode(',', $imagesLocal);
        }
        $subject['subject_desc'] = htmlspecialchars_decode($subject['subject_desc']);
        $subject['subject_desc'] = preg_replace('/<[img|IMG].*?src=[\'|\"](.*?)[\'|\"]/', 
            '<img src="https://www.wzyer.com${1}"', 
            $subject['subject_desc']
        );
        $subject['subject_desc'] = htmlspecialchars($subject['subject_desc']);
        unset($subject['id']);
        $subjectIdNew = Db::table('subject')->insertGetId($subject);
        //题目
        $subjectItemsNew = [];
        foreach($subjectItems as $subjectItem){
            $subjectItemId = $subjectItem['id'];
            unset($subjectItem['id']);
            $subjectItem['subject_id'] = $subjectIdNew;
            //下载图片
            $subjectItem['image'] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subjectItem['image']));
            $i = 1;
            while($i<=12){
                $subjectItem['image_'.$i] = downloadRemoteUploadFile(generateWzyerUploadFullUrl($subjectItem['image_'.$i]));
                $i++;
            }
            $subjectItemIdNew = Db::table('subject_item')->insertGetId($subjectItem);
            $subjectItem['id'] = $subjectItemIdNew;
            $subjectItemsNew[$subjectItemId] = $subjectItem;
        }
        //维度
        Log::notice("subjectStandards: " . json_encode($subjectStandards));
        $subjectStandardsNew = [];
        foreach($subjectStandards as $subjectStandard){
            $subjectStandardId = $subjectStandard['id'];
            unset($subjectStandard['id']);
            $subjectStandard['subject_id'] = $subjectIdNew;
            $subjectStandardIdNew = Db::table('subject_standard')->insertGetId($subjectStandard);
            $subjectStandard['id'] = $subjectStandardIdNew;
            $subjectStandardsNew[$subjectStandardId] = $subjectStandard;
        }
        Log::notice("subjectStandardsNew: " . json_encode($subjectStandardsNew));
        //结果解读
        foreach($subjectStandardLatitudes as $subjectStandardLatitude){
            unset($subjectStandardLatitude['id']);
            $subjectStandardLatitude['subject_id'] = $subjectIdNew;
            if($subjectStandardLatitude['standard_id']){
                //不是整体
                $subjectStandardLatitude['standard_id'] = $subjectStandardsNew[$subjectStandardLatitude['standard_id']]['id'];
            }
            Db::table('subject_standard_latitude')->insert($subjectStandardLatitude);
        }
        //题目维度
        foreach($subjectItemStandards as $subjectItemStandard){
            unset($subjectItemStandard['id']);
            $subjectItemStandard['subject_id'] = $subjectIdNew;
            $subjectItemStandard['item_id'] = $subjectItemsNew[$subjectItemStandard['item_id']]['id'];
            $subjectItemStandard['standard_id'] = $subjectStandardsNew[$subjectItemStandard['standard_id']]['id'];
            Db::table('subject_item_standard')->insert($subjectItemStandard);
        }
        //操作日志
        OperationLogs::I()->subjectLog("导入量表 - {$subject['name']}", 
            beautifyLogArray($subject, [], 'subject'), 
            OperationLogs::OPT_ADD_TYPE, 
            $subjectIdNew);
    }
    /**
     * 复制量表到saas用户
     */
    public function duplicateSubject($subjectId){
        $subject = Db::table('subject')->where('id', $subjectId)->field('*')->find();
        if(empty($subject)){
            exception('无法找到量表');
        }
        //清洗数据
        unset($subject['id']);
        $subject['sn'] = generateSubjectSn();
        $subject['current_price'] = 0;
        $subject['sort'] = 1000;
        unset($subject['create_time']);
        unset($subject['modify_time']);
        $subject['status'] = IndexDefs::ENTITY_DRAFT_STATUS;//草稿
        $subject['label'] = '';
        $subject['participants'] = 0;
        $subject['participants_show'] = 0;
        $subject['total_amount'] = 0;
        $subject['delete_flag'] = 0;
        $subject['qrcode'] = '';
        $subject['uni_app'] = 0;

        $subjectIdNew = Db::table('subject')->insertGetId($subject);
        //题目
        $subjectItemsNew = [];
        $subjectItems = Db::table('subject_item')->where('subject_id', $subjectId)->field('*')->select();
        foreach($subjectItems as $subjectItem){
            $subjectItemId = $subjectItem['id'];
            unset($subjectItem['id']);
            $subjectItem['subject_id'] = $subjectIdNew;
            $subjectItemIdNew = Db::table('subject_item')->insertGetId($subjectItem);
            $subjectItem['id'] = $subjectItemIdNew;
            $subjectItemsNew[$subjectItemId] = $subjectItem;
        }
        //维度
        $subjectStandardsNew = [];
        $subjectStandards = Db::table('subject_standard')->where('subject_id', $subjectId)->field('*')->select();
        foreach($subjectStandards as $subjectStandard){
            $subjectStandardId = $subjectStandard['id'];
            unset($subjectStandard['id']);
            $subjectStandard['subject_id'] = $subjectIdNew;
            $subjectStandardIdNew = Db::table('subject_standard')->insertGetId($subjectStandard);
            $subjectStandard['id'] = $subjectStandardIdNew;
            $subjectStandardsNew[$subjectStandardId] = $subjectStandard;
        }
        //subject_standard_latitude
        //---整体---
        $subjectStandardLatitudes = Db::table('subject_standard_latitude')->where(['subject_id'=>$subjectId, 'standard_id'=>0])->field('*')->select();
        foreach($subjectStandardLatitudes as $subjectStandardLatitude){
            unset($subjectStandardLatitude['id']);
            $subjectStandardLatitude['subject_id'] = $subjectIdNew;
            $subjectStandardLatitude['standard_id'] = 0;
            Db::table('subject_standard_latitude')->insert($subjectStandardLatitude);
        }
        foreach($subjectStandardsNew as $subjectStandardId=>$subjectStandardNew){
            $subjectStandardLatitudes = Db::table('subject_standard_latitude')->where(['subject_id'=>$subjectId, 'standard_id'=>$subjectStandardId])->field('*')->select();
            foreach($subjectStandardLatitudes as $subjectStandardLatitude){
                unset($subjectStandardLatitude['id']);
                $subjectStandardLatitude['subject_id'] = $subjectIdNew;
                $subjectStandardLatitude['standard_id'] = $subjectStandardNew['id'];
                Db::table('subject_standard_latitude')->insert($subjectStandardLatitude);
            }
        }
        //subject_item_standard
        $subjectItemStandards = Db::table('subject_item_standard')->where('subject_id', $subjectId)->field('*')->select();
        foreach($subjectItemStandards as $subjectItemStandard){
            unset($subjectItemStandard['id']);
            $subjectItemStandard['subject_id'] = $subjectIdNew;
            $subjectItemStandard['item_id'] = $subjectItemsNew[$subjectItemStandard['item_id']]['id'];
            $subjectItemStandard['standard_id'] = $subjectStandardsNew[$subjectItemStandard['standard_id']]['id'];
            Db::table('subject_item_standard')->insert($subjectItemStandard);
        }
        //subject_category_relate
        $subjectCategories = Db::table('subject_category_relate')->where('subject_id', $subjectId)->field('*')->select();
        foreach($subjectCategories as $subjectCategory){
            $subjectCategory['subject_id'] = $subjectIdNew;
            Db::table('subject_category_relate')->insert($subjectCategory);
        }
        //操作日志
        OperationLogs::I()->subjectLog("复制量表 - {$subject['name']}", 
            beautifyLogArray($subject, [], 'subject'), 
            OperationLogs::OPT_ADD_TYPE, 
            $subjectIdNew);
    }
}