<?php
use app\Defs;
if(empty($source)){
    include APP_PATH . "mp" . DS . "view" . DS . "subject" . DS . 'report' . DS . "header.php";
}else if($source == 'dian'){
    include APP_PATH . "mp" . DS . "view" . DS . "subject" . DS . 'report' . DS . "header_dian.php";
}
?>
<div class="report-content-section">
    <!--量表与得分------------------------------------------------------------------------------>
    <ion-card mode="md">
        <header class="wzy-rc-head">
            <h2 class="wzy-rc-title"><?=$subject['name']?></h2>
        </header>
    <!--总分-->
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_TOTAL_WEIGHT_CHART, $subject['report_elements'])){ ?>
        <ion-card-content class="wzy-rc-chart">
            <ion-segment id="total-weight-type-switch-segment-<?=$uuid?>" value="original" class="wzy-rc-switch">
                <ion-segment-button value="original">
                    <ion-label>原始分</ion-label>
                </ion-segment-button>
                <ion-segment-button value="standard">
                    <ion-label>标准分</ion-label>
                </ion-segment-button>
            </ion-segment>
            <div id="total_weight_<?=$uuid?>" style="height:250px;"></div>
        </ion-card-content>
    <?php } ?>
    <!--平均分-->
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_AVERAGE_WEIGHT_CHART, $subject['report_elements'])){ ?>
        <ion-card-content class="wzy-rc-chart">
            <ion-segment id="average-weight-type-switch-segment-<?=$uuid?>" value="original" class="wzy-rc-switch">
                <ion-segment-button value="original">
                    <ion-label>原始分</ion-label>
                </ion-segment-button>
                <ion-segment-button value="standard">
                    <ion-label>标准分</ion-label>
                </ion-segment-button>
            </ion-segment>
            <div id="average_weight_<?=$uuid?>" style="height:250px;"></div>
        </ion-card-content>
    <?php } ?>
    <!--阳性数量-->
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_POSITIVE_ITEM_COUNT_CHART, $subject['report_elements'])){ ?>
        <ion-card-content class="wzy-rc-chart">
            <div id="positive_item_count_<?=$uuid?>" style="height:250px;"></div>
        </ion-card-content>
    <?php } ?>
    <!--阳性平均分-->
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_POSITIVE_AVERAGE_WEIGHT_CHART, $subject['report_elements'])){ ?>
        <ion-card-content class="wzy-rc-chart">
            <ion-segment id="positive-average-weight-type-switch-segment-<?=$uuid?>" value="original" class="wzy-rc-switch">
                <ion-segment-button value="original">
                    <ion-label>原始分</ion-label>
                </ion-segment-button>
                <ion-segment-button value="standard">
                    <ion-label>标准分</ion-label>
                </ion-segment-button>
            </ion-segment>
            <div id="positive_average_weight_<?=$uuid?>" style="height:250px;"></div>
        </ion-card-content>
    <?php } ?>
    </ion-card>
    <!--测评报告解读------------------------------------------------------------------------------>
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_RESULT_DESC, $subject['report_elements'])){ ?>
        <!--先尝试“综合评估结果”-->
        <?php
        $standResultExist = false;
        foreach ($order['report_list'] as $v){
            if(isset($v['matched']) && !$v['matched']) continue;
            if($v['standard_id']) {
                $standResultExist = true;
                continue;
            }
        ?>
       <ion-card mode="md">
            <header class="wzy-rc-head">
                <h2 class="wzy-rc-title">综合评估结果</h2>
            </header>
            <div class="wzy-rc-body">
                <?php
                if($v['warning_level'] != \app\Defs::MEASURE_WARNING_UNKOWN_LEVEL){
                ?>
                <div class="wzy-rc-flag"><?=\app\Defs::MEASURE_WARNINGS_MP_HTML[$v['warning_level']]?></div>
                <?php
                }
                ?>
                <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_RESULT_WEIGHT, $subject['report_elements'])){ ?>
                    <div class="wzy-rc-stats">
                        <div class="wzy-rc-stat">
                            <span>原始总分</span>
                            <strong><?=$v['total_weight']?></strong>
                            <em><?=$v['total_weight_min']??''?> - <?=$v['total_weight_max']?></em>
                        </div>
                        <div class="wzy-rc-stat">
                            <span>原始平均分</span>
                            <strong><?=$v['average_weight']?></strong>
                            <em><?=$v['average_weight_min']??''?> - <?=$v['average_weight_max']?></em>
                        </div>
                    </div>
                    <?php if(isset($v['total_weight_standard'])){ ?>
                        <div class="wzy-rc-stats">
                            <div class="wzy-rc-stat">
                                <span>标准总分</span>
                                <strong><?=$v['total_weight_standard']?></strong>
                                <em><?=$v['total_weight_min_standard']??''?> - <?=$v['total_weight_max_standard']?></em>
                            </div>
                            <div class="wzy-rc-stat">
                                <span>标准平均分</span>
                                <strong><?=$v['average_weight_standard']?></strong>
                                <em><?=$v['average_weight_min_standard']??''?> - <?=$v['average_weight_max_standard']?></em>
                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>
                <p class="wzy-rc-text"><?php echo nl2br(implode('<br />', $v['matched_descs']));?></p>
                <?php if(!empty($v['matched_remarks'])){ ?>
                    <div class="wzy-rc-advice">
                        <h3 class="wzy-rc-advice-title">应对建议</h3>
                        <p class="wzy-rc-text"><?=nl2br(implode('<br />', $v['matched_remarks']))?></p>
                    </div>
                <?php } ?>
                <?php if($v['standard_remark']){ ?>
                    <p class="wzy-rc-footnote"><?=$v['standard_remark']?></p>
                <?php } ?>
            </div>
        </ion-card>
        <?php }
        if($standResultExist){
        ?>
        <!-------------------------------------------------------------------------------------->
        <ion-card mode="md">
            <header class="wzy-rc-head">
                <h2 class="wzy-rc-title">各维度评估结果</h2>
            </header>
            <?php foreach ($order['report_list'] as $v){
                if(isset($v['matched']) && !$v['matched']) continue;
                if(empty($v['standard_id'])) continue;
            ?>
            <section class="wzy-rc-dim">
                <div class="wzy-rc-dim-head">
                    <h3 class="wzy-rc-dim-name"><?=$v['latitude']?></h3>
                    <?php
                    if($v['warning_level'] != \app\Defs::MEASURE_WARNING_UNKOWN_LEVEL){
                        echo \app\Defs::MEASURE_WARNINGS_MP_HTML[$v['warning_level']];
                    }
                    ?>
                </div>
                <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_RESULT_WEIGHT, $subject['report_elements'])){ ?>
                    <div class="wzy-rc-stats">
                        <div class="wzy-rc-stat">
                            <span>原始总分</span>
                            <strong><?=$v['total_weight']?></strong>
                            <em><?=$v['total_weight_min']??''?> - <?=$v['total_weight_max']?></em>
                        </div>
                        <div class="wzy-rc-stat">
                            <span>原始平均分</span>
                            <strong><?=$v['average_weight']?></strong>
                            <em><?=$v['average_weight_min']??''?> - <?=$v['average_weight_max']?></em>
                        </div>
                    </div>
                    <?php if(isset($v['total_weight_standard'])){ ?>
                        <div class="wzy-rc-stats">
                            <div class="wzy-rc-stat">
                                <span>标准总分</span>
                                <strong><?=$v['total_weight_standard']?></strong>
                                <em><?=$v['total_weight_min_standard']??''?> - <?=$v['total_weight_max_standard']?></em>
                            </div>
                            <div class="wzy-rc-stat">
                                <span>标准平均分</span>
                                <strong><?=$v['average_weight_standard']?></strong>
                                <em><?=$v['average_weight_min_standard']??''?> - <?=$v['average_weight_max_standard']?></em>
                            </div>
                        </div>
                    <?php } ?>
                <?php } ?>
                <p class="wzy-rc-text"><?php echo nl2br(implode('<br />', $v['matched_descs']));?></p>
                <?php if(!empty($v['matched_remarks'])){ ?>
                    <div class="wzy-rc-advice">
                        <h3 class="wzy-rc-advice-title">应对建议</h3>
                        <p class="wzy-rc-text"><?=nl2br(implode('<br />', $v['matched_remarks']))?></p>
                    </div>
                <?php } ?>
                <?php if($v['standard_remark']){ ?>
                    <p class="wzy-rc-footnote"><?=$v['standard_remark']?></p>
                <?php } ?>
            </section>
            <?php } ?>
        </ion-card>
        <?php } ?>
    <?php } ?>
    <!----------------------------------------------------------------------------------------->
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_VIDEO_AUDIO, $subject['report_elements'])){ ?>
        <!--视频-->
        <?php if($subject['video_url']){ ?>
            <ion-card mode="md">
                <header class="wzy-rc-head">
                    <h2 class="wzy-rc-title">视频解说</h2>
                </header>
                <div class="wzy-rc-media">
                    <video controls="controls" src="<?=$subject['video_url']?>">
                        your browser does not support the video tag
                    </video>
                </div>
            </ion-card>
        <?php } ?>
        <!--音频-->
        <?php if($subject['audio_url']){ ?>
            <ion-card mode="md">
                <header class="wzy-rc-head">
                    <h2 class="wzy-rc-title">音频解说</h2>
                </header>
                <div class="wzy-rc-media">
                    <audio controls="controls" src="<?=$subject['audio_url']?>">
                        your browser does not support the audio tag
                    </audio>
                </div>
            </ion-card>
        <?php } ?>
    <?php } ?>
    <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_STORY, $subject['report_elements'])){ ?>
        <!--专家建议-->
        <?php if($subject['report_story1']){ ?>
            <ion-card mode="md">
                <header class="wzy-rc-head">
                    <h2 class="wzy-rc-title">专家建议</h2>
                </header>
                <div class="wzy-rc-body">
                    <?php for ($i=1; $i<=6; $i++){ if($subject['report_story'.$i]){ ?>
                        <div class="wzy-rc-story">
                            <?php if (!empty($subject['report_image'.$i])){ ?>
                                <img class="wzy-rc-story-avatar" src="<?=generateThumbnailUrl($subject['report_image'.$i], 100)?>" alt="">
                            <?php } ?>
                            <div class="wzy-rc-story-body">
                                <?php echo htmlspecialchars_decode($subject['report_story'.$i]); ?>
                            </div>
                        </div>
                    <?php }} ?>
                </div>
            </ion-card>
        <?php } ?>
    <?php } ?>
</div>
<script type="text/javascript">
    var reportTpl_<?=$uuid?> = (function(){
        //总分
        var chartInstanceTotalWeight = null;
        //平均分
        var chartInstanceAverageWeight = null;
        //阳性数量
        var chartInstancePositiveItemCount = null;
        //阳性平均分
        var chartInstancePositiveAverageWeight = null;
        function createChart(title, element, xData, seriesData, seriesDataMax, color) {
            var chartInstance = echarts.init(element);
            chartInstance.setOption({
                title: {
                    text: title,
                    textStyle:{
                        color: '#22383e',
                        fontSize: 13,
                        fontWeight: 600
                    }
                },
                grid: {
                    left: 6,
                    right: 14,
                    top: 36,
                    bottom: 34,
                    containLabel: true
                },
                legend: {
                    data: [title, '最大值'],
                    left: 'right',
                    bottom: 4,
                    itemWidth: 8,
                    itemHeight: 8,
                    textStyle: {
                        color: '#7b9297',
                        fontSize: 10
                    }
                },
                xAxis: {
                    type: 'category',
                    data: xData,
                    axisTick: {
                        show: false
                    },
                    axisLine: {
                        lineStyle: {
                            color: 'rgba(14, 42, 48, 0.12)'
                        }
                    },
                    axisLabel: {
                        rotate: 45,
                        color: '#7b9297',
                        fontSize: 9,
                        interval: 0,
                        margin: 8
                    }
                },
                yAxis: {
                    type: 'value',
                    axisLine: {
                        show: false
                    },
                    axisTick: {
                        show: false
                    },
                    axisLabel: {
                        color: '#7b9297',
                        fontSize: 9
                    },
                    splitLine: {
                        lineStyle: {
                            color: 'rgba(14, 42, 48, 0.06)',
                            type: 'dashed'
                        }
                    }
                },
                series: [{
                    name: title,
                    data: seriesData,
                    type: 'bar',
                    barCategoryGap: "50%",
                    //barWidth: 45,
                    labelLayout: {
                        hideOverlap: true
                    },
                    label: {
                        show: true,
                        position: 'top',
                        color: '#22383e',
                        fontSize: 9,
                        fontWeight: 600
                    },
                    itemStyle: {
                        color: color,
                        borderRadius: [5, 5, 0, 0]
                    }
                },
                {
                    name: '最大值',
                    data: seriesDataMax,
                    type: 'line',
                    symbol: 'circle',
                    symbolSize: 5,
                    smooth: true,
                    label: {
                        show: false
                    },
                    lineStyle: {
                        width: 1.5,
                        color: '#c07a2e'
                    },
                    itemStyle: {
                        color: '#c07a2e'
                    }
                }]
            });
            return chartInstance;
        }
        return {
            init:function(){
                var result = <?=$order['result']?>;
                var xData = [];
                var xDataStandard = [];
                var seriesDataItemCount = [];
                //原始分
                var seriesDataTotalWeight = [];
                var seriesDataTotalWeightMax = [];
                var seriesDataAverageWeight = [];
                var seriesDataAverageWeightMax = [];
                var seriesDataPositiveAverageWeight = [];
                //标准分
                var seriesDataTotalWeightStandard = [];
                var seriesDataTotalWeightMaxStandard = [];
                var seriesDataAverageWeightStandard = [];
                var seriesDataAverageWeightMaxStandard = [];
                var seriesDataPositiveAverageWeightStandard = [];

                var seriesDataPositiveItemCount = [];
                
                result.reportList.forEach(function(v){
                    xData.push(v.latitude);
                    seriesDataItemCount.push(v.item_count || 0);
                    //原始分
                    seriesDataTotalWeight.push(v.total_weight || 0);
                    seriesDataTotalWeightMax.push(v.total_weight_max || 0);
                    seriesDataAverageWeight.push(v.average_weight || 0);
                    seriesDataAverageWeightMax.push(v.average_weight_max || 0);
                    seriesDataPositiveAverageWeight.push(v.positive_average_weight || 0);

                    //标准分
                    if(v.total_weight_standard !== undefined && v.total_weight_standard !== null){
                        xDataStandard.push(v.latitude);
                        seriesDataTotalWeightStandard.push(v.total_weight_standard || 0);
                        seriesDataTotalWeightMaxStandard.push(v.total_weight_max_standard || 0);
                        seriesDataAverageWeightStandard.push(v.average_weight_standard || 0);
                        seriesDataAverageWeightMaxStandard.push(v.average_weight_max_standard || 0);
                        seriesDataPositiveAverageWeightStandard.push(v.positive_average_weight_standard || 0);
                    }
                    seriesDataPositiveItemCount.push(v.positive_item_count || 0);
                });
                //总分
                <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_TOTAL_WEIGHT_CHART, $subject['report_elements'])){ ?>
                    if(seriesDataTotalWeightStandard.length == 0){
                        $('#total-weight-type-switch-segment-<?=$uuid?>').hide();
                    }
                    if(seriesDataTotalWeight.some(function(ele){ return ele > 0; })){
                        chartInstanceTotalWeight = createChart('总分', 
                            document.getElementById('total_weight_<?=$uuid?>'), 
                            xData, 
                            seriesDataTotalWeight,
                            seriesDataTotalWeightMax,
                            '#7fd7d4'
                        );
                        $('#total-weight-type-switch-segment-<?=$uuid?>').on('ionChange', function(evt){
                            var value = evt.target.value;
                            if(value == 'original'){
                                //原始分
                                chartInstanceTotalWeight = createChart('总分', 
                                    document.getElementById('total_weight_<?=$uuid?>'), 
                                    xData, 
                                    seriesDataTotalWeight,
                                    seriesDataTotalWeightMax,
                                    '#7fd7d4'
                                );
                            }else if(value == 'standard'){
                                //标准分
                                chartInstanceTotalWeight = createChart('标准总分', 
                                    document.getElementById('total_weight_<?=$uuid?>'), 
                                    xDataStandard, 
                                    seriesDataTotalWeightStandard,
                                    seriesDataTotalWeightMaxStandard,
                                    '#7fd7d4'
                                );
                            }
                        });
                    }else{
                        $('#total_weight_<?=$uuid?>').parent().hide();   
                    }
                <?php } ?>
                //平均分
                <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_AVERAGE_WEIGHT_CHART, $subject['report_elements'])){ ?>
                    if(seriesDataAverageWeightStandard.length == 0){
                        $('#average-weight-type-switch-segment-<?=$uuid?>').hide();
                    }
                    if(seriesDataAverageWeight.some(function(ele){ return ele > 0; })){
                        chartInstanceAverageWeight = createChart('平均分', 
                            document.getElementById('average_weight_<?=$uuid?>'), 
                            xData, 
                            seriesDataAverageWeight,
                            seriesDataAverageWeightMax, 
                            '#7fd7d4'
                        );
                        $('#average-weight-type-switch-segment-<?=$uuid?>').on('ionChange', function(evt){
                            var value = evt.target.value;
                            if(value == 'original'){
                                //原始分
                                chartInstanceAverageWeight = createChart('平均分', 
                                    document.getElementById('average_weight_<?=$uuid?>'),
                                    xData, 
                                    seriesDataAverageWeight,
                                    seriesDataAverageWeightMax, 
                                    '#7fd7d4'
                                );
                            }else if(value == 'standard'){
                                //标准分
                                chartInstanceAverageWeight = createChart('标准平均分', 
                                    document.getElementById('average_weight_<?=$uuid?>'),
                                    xDataStandard, 
                                    seriesDataAverageWeightStandard,
                                    seriesDataAverageWeightMaxStandard, 
                                    '#7fd7d4'
                                );
                            }
                        });
                    }else{
                        $('#average_weight_<?=$uuid?>').parent().hide();   
                    }
                <?php } ?>
                //阳性数量
                <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_POSITIVE_ITEM_COUNT_CHART, $subject['report_elements'])){ ?>
                    if(seriesDataPositiveItemCount.some(function(ele){ return ele > 0; })){
                        chartInstancePositiveItemCount = createChart('阳性数量', 
                            document.getElementById('positive_item_count_<?=$uuid?>'), 
                            xData, 
                            seriesDataPositiveItemCount,
                            seriesDataItemCount, 
                            '#7fd7d4');
                    }else{
                        $('#positive_item_count_<?=$uuid?>').parent().hide();   
                    }
                <?php } ?>
                //阳性平均分
                <?php if(in_array(Defs::SUBJECT_REPORT_ELEMENT_POSITIVE_AVERAGE_WEIGHT_CHART, $subject['report_elements'])){ ?>
                    if(seriesDataPositiveAverageWeightStandard.length == 0){
                        $('#positive-average-weight-type-switch-segment-<?=$uuid?>').hide();
                    }
                    if(seriesDataPositiveAverageWeight.some(function(ele){ return ele > 0; })){
                        chartInstancePositiveAverageWeight = createChart('阳性平均分', 
                            document.getElementById('positive_average_weight_<?=$uuid?>'), 
                            xData, 
                            seriesDataPositiveAverageWeight,
                            seriesDataAverageWeightMax, 
                            '#7fd7d4'
                        );
                        $('#positive-average-weight-type-switch-segment-<?=$uuid?>').on('ionChange', function(evt){
                            var value = evt.target.value;
                            if(value == 'original'){
                                //原始分
                                chartInstancePositiveAverageWeight = createChart('阳性平均分', 
                                    document.getElementById('positive_average_weight_<?=$uuid?>'), 
                                    xData, 
                                    seriesDataPositiveAverageWeight,
                                    seriesDataAverageWeightMax, 
                                    '#7fd7d4'
                                );
                            }else if(value == 'standard'){
                                //标准分
                                chartInstancePositiveAverageWeight = createChart('标准阳性平均分', 
                                    document.getElementById('positive_average_weight_<?=$uuid?>'), 
                                    xDataStandard, 
                                    seriesDataPositiveAverageWeightStandard,
                                    seriesDataAverageWeightMaxStandard, 
                                    '#7fd7d4'
                                );
                            }
                        });
                    }else{
                        $('#positive_average_weight_<?=$uuid?>').parent().hide();   
                    }
                <?php } ?>
                $(window).on('resize', function(){
                    reportTpl_<?=$uuid?>.resize();
                });
            },
            resize:function(){
                if(chartInstanceTotalWeight){
                    setTimeout(function(){
                        chartInstanceTotalWeight.resize();
                    }, 500);
                }
                if(chartInstanceAverageWeight){
                    setTimeout(function(){
                        chartInstanceAverageWeight.resize();
                    }, 500);
                }
                if(chartInstancePositiveItemCount){
                    setTimeout(function(){
                        chartInstancePositiveItemCount.resize();
                    }, 500);
                }
                if(chartInstancePositiveAverageWeight){
                    setTimeout(function(){
                        chartInstancePositiveAverageWeight.resize();
                    }, 500);
                }
            }
        };
    })();
    /************************************************************************************/
    initFuncs.push(reportTpl_<?=$uuid?>.init.bind(reportTpl_<?=$uuid?>));
</script>
<?php
if(empty($source)){
    include APP_PATH . "mp" . DS . "view" . DS . "subject" . DS . 'report' . DS . "footer.php";
}else if($source == 'dian'){
    include APP_PATH . "mp" . DS . "view" . DS . "subject" . DS . 'report' . DS . "footer_dian.php";
}
?>