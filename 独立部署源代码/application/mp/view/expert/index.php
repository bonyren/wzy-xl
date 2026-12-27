<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-tabs>
<ion-tab>
    <ion-header class="wzy-topbar ion-no-border">
        <ion-toolbar>
            <ion-title><span class="wzy-topbar-title">专家预约</span></ion-title>
        </ion-toolbar>
        <ion-toolbar class="wzy-search-toolbar">
            <ion-searchbar id="expert-searchbar" placeholder="请输入专家关键词"></ion-searchbar>
        </ion-toolbar>
    </ion-header>
    <ion-content id="page-expert">
        <div class="wzy-chip-bar">
            <div id="expert-category-chips" class="wzy-chips">
                <button type="button" class="wzy-chip is-active" data-category-id="0">全部</button>
                <?php foreach ($categories as $id=>$v): ?>
                <button type="button" class="wzy-chip" data-category-id="<?=$id?>"><?=$v['name']?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="expert_item_list" class="wzy-expert-list"></div>
        <ion-infinite-scroll id="expert_item_list_scroll">
            <ion-infinite-scroll-content></ion-infinite-scroll-content>
        </ion-infinite-scroll>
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
            title: "专家预约 - <?=sanitizeStringForJsVariable($_studio['store_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($_studio['store_desc']??'')?>", // 分享描述
            link: window.location.href, // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl(systemSetting('general_organisation_logo'), 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateAppMessageShareData success');
            }
        });
        //分享朋友圈
        wx.updateTimelineShareData({
            title: "专家预约 - <?=sanitizeStringForJsVariable($_studio['store_name']??'')?>", // 分享标题
            desc: "<?=generateShareDesc($_studio['store_desc']??'')?>", // 分享描述
            link: window.location.href, // 分享链接，该链接域名或路径必须与当前页面对应的公众号JS安全域名一致
            imgUrl: '<?=SITE_URL . generateThumbnailUrl(systemSetting('general_organisation_logo'), 150)?>', // 分享图标
            success: function () {
                // 设置成功
                console.log('updateTimelineShareData success');
            }
        });
    });
<?php } ?>
    var expertDetailUrl = '<?=url('mp/Expert/detail')?>';
    var expertAppointUrl = '<?=url('mp/Expert/appointTime')?>';

    var expertCategory = (function($){
        function createItemListBox(itemList) {
            let _html = ''
            for (let i = 0, l = itemList.length; i < l; i++) {
                var item = itemList[i];
                _html += '<div class="wzy-expert-card" data-expert-id="' + item.id + '">' +
                    '<div class="wzy-expert-avatar">' +
                        '<img src="' + item.workimg_url + '" alt="">' +
                    '</div>' +
                    '<div class="wzy-expert-body">' +
                        '<div class="wzy-expert-head">' +
                            '<h3 class="wzy-expert-name"><a href="' + expertDetailUrl + '?expertId=' + item.id + '">' + item.real_name + '</a></h3>' +
                            '<span class="wzy-expert-price"><em>￥</em>' + item.appoint_fee + '</span>' +
                        '</div>' +
                        '<p class="wzy-expert-quality">' + item.expert_quality + '</p>' +
                        '<div class="wzy-expert-tags">' +
                            item.target_names.map(function(name){return '<span>' + name + '</span>';}).join('') +
                        '</div>' +
                        '<div class="wzy-expert-footer">' +
                            '<span class="wzy-expert-exp">' + item.consult_quantity + '小时经验</span>' +
                            '<div class="wzy-expert-actions">' +
                                '<a class="wzy-expert-btn-ghost" href="' + expertDetailUrl + '?expertId=' + item.id + '">详情</a>' +
                                '<a class="wzy-expert-btn-primary" href="' + expertAppointUrl + '?expertId=' + item.id + '">立即预约</a>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            }
            return _html;
        }
        var _expertCategoryId = 0;
        var _expertName = '';
        var _curPage = 1;
        var _pageRows = 5;
        var _pageEnd = false;

        function getItemList(callback) {
            var itemList = [];
            $.ajax({
                type: 'POST',
                url: '<?=url('mp/Expert/expert')?>',
                data: {
                    categoryId: _expertCategoryId,
                    name: _expertName,
                    page: _curPage,
                    rows: _pageRows
                },
                dataType: 'json',
                success: function(result){
                    var itemList = result.rows;
                    var pageEnd = result.page_end;
                    var _itemListBox_html = createItemListBox(itemList);
                    if(!_itemListBox_html && _curPage === 1){
                        _itemListBox_html = '<div class="wzy-empty">没有找到相关专家，换个关键词试试</div>';
                    }
                    $('#expert_item_list').append(_itemListBox_html);
                    callback && callback(pageEnd);
                },
                error:function(){
                    TOAST.error("当前网络不可用，请检查网络！");
                    callback && callback(pageEnd);
                }
            });
        }
        function nomore(){
            $('#expert_item_list').append('<div class="text-center"><ion-note></ion-note></div>');
        }
        return {
            searchExpert(name){
                if(LOADING.isLoading()){
                    return;
                }
                _expertName = name;
                _curPage = 1;
                _pageEnd = false;
                LOADING.show('正在加载').then(()=>{
                    $('#expert_item_list').empty();
                    getItemList(function(pageEnd){
                        _pageEnd = pageEnd;
                        if(_pageEnd){
                            nomore();
                        }
                        LOADING.hide();
                    });
                });
            },
            searchCategory(id){
                if(LOADING.isLoading()){
                    return;
                }
                _expertCategoryId = id;
                _curPage = 1;
                _pageEnd = false;
                LOADING.show('正在加载').then(()=>{
                    $('#expert_item_list').empty();
                    getItemList(function(pageEnd){
                        _pageEnd = pageEnd;
                        if(_pageEnd){
                            nomore();
                        }
                        LOADING.hide();
                    });
                });
            },
            loadMore(callback){
                if(_pageEnd) {
                    callback && callback();
                    return;
                }
                if(LOADING.isLoading()){
                    return;
                }
                _curPage++;
                LOADING.show('正在加载').then(()=>{
                    getItemList(function(pageEnd){
                        _pageEnd = pageEnd;
                        if(_pageEnd){
                            nomore();
                        }
                        LOADING.hide();
                        callback && callback();
                    });
                });
            }
        };
    })(jQuery);

    $(function() {
        $(document).on('ionChange', '#expert-searchbar', function(evt) {
            var name = evt.target.value;
            expertCategory.searchExpert(name);
        });
        $(document).on('ionClear', '#expert-searchbar', function(evt) {
            expertCategory.searchExpert('');
        });
        $('#expert-category-chips').on('click', '.wzy-chip', function(){
            var $chip = $(this);
            if($chip.hasClass('is-active')){
                return false;
            }
            $('#expert-category-chips .wzy-chip').removeClass('is-active');
            $chip.addClass('is-active');
            expertCategory.searchCategory($chip.attr('data-category-id'));
            return false;
        });
        $('#expert_item_list_scroll').on('ionInfinite', function(evt){
            expertCategory.loadMore(function(){
                evt.target.complete();
            });
        });
        /***************************************************************************************************/
        //////////////////////////////////////////////////////
        expertCategory.searchExpert('');
    });
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>
