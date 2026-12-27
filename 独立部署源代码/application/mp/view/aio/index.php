<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-tabs>
<ion-tab>
    <ion-header class="wzy-topbar ion-no-border">
        <ion-toolbar>
            <ion-title><span class="wzy-topbar-title">首页</span></ion-title>
        </ion-toolbar>
        <!--
        <ion-toolbar>
            <ion-searchbar id="searchInput" placeholder="请输入测评关键词"></ion-searchbar>
        </ion-toolbar>
        -->
    </ion-header>
    <ion-content color="bg">
        <!-- 品牌区 -->
        <section class="wzy-hero">
            <div class="wzy-hero-rings" aria-hidden="true"><i></i><i></i><i></i></div>
            <h1 class="wzy-hero-title">读懂自己<br>从一次测评开始</h1>
            <p class="wzy-hero-desc">专业心理量表，帮你看清情绪与状态背后的原因</p>
            <a class="wzy-hero-cta" href="<?=url('mp/Aio/category')?>">开始测评</a>
        </section>
        <!-- 头部轮播 -->
        <div id="swiper-top-banner" class="swiper">
            <ul class="swiper-wrapper">
                <?php
                foreach ($banners as $index=>$banner){
                ?>
                <li class="swiper-slide">
                    <p>
                        <a href="<?=url('mp/Aio/detail',['id'=>$banner['id']])?>">
                            <img src="<?=generateThumbnailUrl($banner['banner_img'], 500)?>" alt="<?=$banner['name']?>">
                        </a>
                    </p>
                </li>
                <?php } ?>
            </ul>
            <div class="swiper-pagination"></div>
        </div>
        <!--热门测评-->
        <section id="popular-subjects" class="wzy-section">
            <div class="wzy-section-head">
                <h2 class="wzy-section-title">热门测评</h2>
                <span class="wzy-section-count">共 <?=count($populars)?> 项</span>
            </div>
            <div id="swiper-popular-subjects" class="swiper">
                <div class="swiper-wrapper">
                    <?php foreach($populars as $popular){ ?>
                    <div class="swiper-slide">
                        <article class="subject-card" data-subject-id="<?=$popular['id']?>">
                            <div class="subject-card-cover">
                                <img src="<?=$popular['image_url']?>" alt="<?=htmlspecialchars($popular['name'])?>">
                            </div>
                            <div class="subject-card-body">
                                <div class="subject-card-name"><?=$popular['name']?></div>
                                <div class="subject-card-meta">
                                    <span><b><?=$popular['items']?></b> 题</span>
                                    <span><b><?=formatTimes($popular['participants'])?></b> 人已测</span>
                                </div>
                            </div>
                        </article>
                    </div>
                    <?php } ?>
                </div>
                <!-- 分页器 -->
                <div class="swiper-pagination"></div>
            </div>
        </section>
        <!--精选量表-->
        <section id="featured-subjects" class="wzy-section">
            <div class="wzy-section-head">
                <h2 class="wzy-section-title">精选测评</h2>
                <span class="wzy-section-count">共 <?=count($featureds)?> 项</span>
            </div>
            <ul class="wzy-subject-list wzy-subject-panel">
                <?php foreach ($featureds as $featured){ ?>
                <li class="wzy-subject-item wzy-subject-row" data-subject-id="<?=$featured['id']?>">
                    <div class="wzy-subject-row-cover">
                        <img src="<?=$featured['image_url']?>" alt="<?=htmlspecialchars($featured['name'])?>">
                    </div>
                    <div class="wzy-subject-row-body">
                        <h3 class="wzy-subject-row-name"><a href="<?=url('mp/Aio/detail',['id'=>$featured['id']])?>"><?=$featured['name']?></a></h3>
                        <?php if(trim($featured['subtitle']) !== ''){ ?>
                        <p class="wzy-subject-row-sub"><?=$featured['subtitle']?></p>
                        <?php } ?>
                        <?php if(!empty($featured['category_names'])){ ?>
                        <div class="wzy-subject-row-tags">
                            <?php foreach($featured['category_names'] as $categoryName){ ?>
                            <span><?=$categoryName?></span>
                            <?php } ?>
                        </div>
                        <?php } ?>
                        <div class="wzy-subject-row-meta">
                            <span><b><?=$featured['items']?></b> 题</span>
                            <span><b><?=formatTimes($featured['participants'])?></b> 人已测</span>
                        </div>
                    </div>
                </li>
                <?php } ?>
            </ul>
        </section>
        <div class="boundry">
            <span>已经到底了</span>
        </div>
    </ion-content>
</ion-tab>
<?php
$_current_tab = 'index';
include APP_PATH . "mp/view/aio/tabbar.php";
?>
</ion-tabs>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script_no_weixin.php";
?>
<script type="text/javascript">

//搜索
/*
function startSearch() {
    setTimeout(function(){
        var keyword = $.trim($('#searchInput').val());
        if(keyword == ''){
            return;
        }
        window.location.href = '<?=url('mp/Aio/category')?>&name='+encodeURIComponent(keyword);
    }, 200);
}*/
//轮播
    var bannerSwiper = new Swiper('#swiper-top-banner', {
        direction: 'horizontal',
        loop: true,
        autoplay: {
            delay: 3000
        },
        // 如果需要分页器
        pagination: {
            el: '.swiper-pagination',
        },
        paginationType: 'bullets'
    });
//热门
    var popularSubjectsSwiper = new Swiper('#swiper-popular-subjects', {
        direction: 'horizontal',
        loop: false,
        autoplay: {
            delay: 3000
        },
        // 如果需要分页器
        pagination: {
            el: '.swiper-pagination',
        },
        paginationType: 'bullets'
    });
    $(document).on('click', '.swiper-wrapper .subject-card', function(e){
        var subjectId = $(this).data('subjectId');
        var subjectDetailUrl = '<?=url('mp/Aio/detail')?>';
        subjectDetailUrl = GLOBAL.func.addUrlParam(subjectDetailUrl, 'id', subjectId);
        window.location.assign(subjectDetailUrl);
        return false;
    });
//精选
    $(document).on('click', '.wzy-subject-list .wzy-subject-item', function(e){
        var subjectId = $(this).data('subjectId');
        var subjectDetailUrl = '<?=url('mp/Aio/detail')?>';
        subjectDetailUrl = GLOBAL.func.addUrlParam(subjectDetailUrl, 'id', subjectId);
        window.location.assign(subjectDetailUrl);
        return false;
    });
/******************************************处理搜索*************************************************/
/*
$(document).on('ionChange', '#searchInput', function(evt) {
    startSearch();
});
*/
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>