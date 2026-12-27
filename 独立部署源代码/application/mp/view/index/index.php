<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
use app\index\logic\Defs as IndexDefs;

$storeName = trim($_studio['store_name'] ?? '');
$storeDesc = trim($_studio['store_desc'] ?? '');
$heroDesc = ($storeDesc !== '' && $storeDesc !== $storeName) ? $storeDesc : '专业心理量表，帮你看清情绪与状态背后的原因。';
$showPrice = systemSetting('subject_show_price') == 'yes';
$showBanner = in_array(IndexDefs::STORE_INDEX_SECTION_BANNER, $_studio['store_index_sections']) && !empty($banners);
$showPopular = in_array(IndexDefs::STORE_INDEX_SECTION_POPULAR, $_studio['store_index_sections']) && !empty($populars);
$showFeatured = in_array(IndexDefs::STORE_INDEX_SECTION_FEATURED, $_studio['store_index_sections']) && !empty($featureds);
$showAssessEntry = in_array(IndexDefs::STORE_BOTTOM_TAB_PSYCHOLOGY, $_studio['store_bottom_tabs']);
?>
<ion-app>
<ion-tabs>
<ion-tab>
    <ion-header class="wzy-topbar ion-no-border">
        <ion-toolbar>
            <ion-title><span class="wzy-topbar-title"><?=htmlspecialchars($storeName !== '' ? $storeName : '心理健康测评')?></span></ion-title>
        </ion-toolbar>
        <!--
        <ion-toolbar>
            <ion-searchbar id="searchInput" placeholder="请输入测评关键词"></ion-searchbar>
        </ion-toolbar>
        -->
    </ion-header>
    <ion-content id="page-index">
        <!-- 品牌区 -->
        <section class="wzy-hero">
            <div class="wzy-hero-rings" aria-hidden="true"><i></i><i></i><i></i></div>
            <h1 class="wzy-hero-title">读懂自己<br>从一次测评开始</h1>
            <p class="wzy-hero-desc"><?=htmlspecialchars($heroDesc)?></p>
            <?php if($showAssessEntry){ ?>
            <a class="wzy-hero-cta" href="<?=url('mp/Subject/category')?>">开始测评</a>
            <?php } ?>
        </section>
        <!-- 头部轮播 -->
        <?php if($showBanner){ ?>
        <div id="swiper-top-banner" class="swiper">
            <ul class="swiper-wrapper">
                <?php foreach ($banners as $banner){ ?>
                <li class="swiper-slide">
                    <a href="<?=url('mp/Subject/detail',['id'=>$banner['id']])?>">
                        <img src="<?=generateThumbnailUrl($banner['banner_img'], 500)?>" alt="<?=htmlspecialchars($banner['name'])?>">
                    </a>
                </li>
                <?php } ?>
            </ul>
            <div class="swiper-pagination"></div>
        </div>
        <?php } ?>
        <!--热门测评-->
        <?php if($showPopular){ ?>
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
                                <?php if($popular['current_price'] <= 0){ ?>
                                <span class="wzy-free-tag">免费</span>
                                <?php } ?>
                            </div>
                            <div class="subject-card-body">
                                <div class="subject-card-name"><?=$popular['name']?></div>
                                <div class="subject-card-meta">
                                    <?php if($showPrice && $popular['current_price'] > 0){ ?>
                                    <span class="subject-card-price"><em>￥</em><?=$popular['current_price']?></span>
                                    <?php } ?>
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
        <?php } ?>
        <!--精选量表-->
        <?php if($showFeatured){ ?>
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
                        <h3 class="wzy-subject-row-name"><a href="<?=url('mp/Subject/detail',['id'=>$featured['id']])?>"><?=$featured['name']?></a></h3>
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
                            <?php if($showPrice){ ?>
                            <span class="wzy-subject-row-price"><?php
                                if($featured['current_price'] > 0){
                                    echo '<em>￥</em>' . $featured['current_price'];
                                }else{
                                    echo '免费';
                                }
                            ?></span>
                            <?php } ?>
                            <span><b><?=$featured['items']?></b> 题</span>
                            <span><b><?=formatTimes($featured['participants'])?></b> 人已测</span>
                        </div>
                    </div>
                </li>
                <?php } ?>
            </ul>
        </section>
        <?php } ?>
        <div class="boundry">
            <span>已经到底了</span>
        </div>
    </ion-content>
</ion-tab>
<?php
include APP_PATH . "mp/view/common/tabbar.php";
?>
</ion-tabs>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script type="text/javascript">
<?php
if (systemSetting('general_site_environment') == 'WEIXIN') {
?>
    wx.ready(function(){
        //分享好友
        wx.updateAppMessageShareData({ 
            title: "<?=sanitizeStringForJsVariable($_studio['store_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($_studio['store_desc']??'')?>", // 分享描述
            link: "<?=SITE_URL . $_home_url?>", // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl(systemSetting('general_organisation_logo'), 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateAppMessageShareData success');
            }
        });
        //分享朋友圈
        wx.updateTimelineShareData({ 
            title: "<?=sanitizeStringForJsVariable($_studio['store_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($_studio['store_desc']??'')?>", // 分享描述
            link: "<?=SITE_URL. $_home_url?>", // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl(systemSetting('general_organisation_logo'), 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateTimelineShareData success');
            }
        });
        wx.onMenuShareAppMessage({ 
            title: "<?=sanitizeStringForJsVariable($_studio['store_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($_studio['store_desc']??'')?>", // 分享描述
            link: "<?=SITE_URL . $_home_url?>", // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl(systemSetting('general_organisation_logo'), 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('onMenuShareAppMessage success');
            }
        });
        wx.onMenuShareTimeline({ 
            title: "<?=sanitizeStringForJsVariable($_studio['store_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($_studio['store_desc']??'')?>", // 分享描述
            link: "<?=SITE_URL . $_home_url?>", // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl(systemSetting('general_organisation_logo'), 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('onMenuShareTimeline success');
            }
        });
    });
<?php } ?>
//搜索
/*
function startSearch() {
    setTimeout(function(){
        var keyword = $.trim($('#searchInput').val());
        if(keyword == ''){
            return;
        }
        window.location.href = '<?=url('mp/Subject/category')?>&name='+encodeURIComponent(keyword);
    }, 200);
}*/
//轮播
<?php if($showBanner){ ?>
    var bannerSwiper = new Swiper('#swiper-top-banner', {
        direction: 'horizontal',
        loop: true,
        autoplay: {
            delay: 3000
        },
        // 如果需要分页器
        pagination: {
            el: '#swiper-top-banner .swiper-pagination',
            clickable: true
        },
        paginationType: 'bullets'
    });
<?php } ?>
//热门
<?php if($showPopular){ ?>
    var popularSubjectsSwiper = new Swiper('#swiper-popular-subjects', {
        direction: 'horizontal',
        slidesPerView: 'auto',
        spaceBetween: 10,
        loop: false,
        autoplay: {
            delay: 4000,
            disableOnInteraction: true
        },
        // 如果需要分页器
        pagination: {
            el: '#swiper-popular-subjects .swiper-pagination',
            clickable: true
        },
        paginationType: 'bullets'
    });
    $(document).on('click', '.swiper-wrapper .subject-card', function(e){
        var subjectId = $(this).data('subjectId');
        var subjectDetailUrl = '<?=url('mp/Subject/detail')?>';
        subjectDetailUrl = GLOBAL.func.addUrlParam(subjectDetailUrl, 'id', subjectId);
        window.location.assign(subjectDetailUrl);
        return false;
    });
<?php } ?>
//精选
<?php if($showFeatured){ ?>
    $(document).on('click', '.wzy-subject-list .wzy-subject-item', function(e){
        var subjectId = $(this).data('subjectId');
        var subjectDetailUrl = '<?=url('mp/Subject/detail')?>';
        subjectDetailUrl = GLOBAL.func.addUrlParam(subjectDetailUrl, 'id', subjectId);
        window.location.assign(subjectDetailUrl);
        return false;
    });
<?php } ?>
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
