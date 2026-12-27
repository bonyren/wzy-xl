<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-tabs>
<ion-tab>
    <ion-header class="wzy-topbar ion-no-border">
        <ion-toolbar>
            <ion-title><span class="wzy-topbar-title">测评分类</span></ion-title>
        </ion-toolbar>
        <ion-toolbar class="wzy-search-toolbar">
            <ion-searchbar id="subject-searchbar" placeholder="请输入测评关键词" value="<?=htmlspecialchars($name ?? '')?>"></ion-searchbar>
        </ion-toolbar>
    </ion-header>
    <ion-content id="page-category">
        <div class="wzy-chip-bar">
            <div id="category-chips" class="wzy-chips">
                <button type="button" class="wzy-chip is-active" data-category-id="0">全部</button>
                <?php foreach ($categories as $id=>$v): ?>
                <button type="button" class="wzy-chip" data-category-id="<?=$id?>"><?=$v['name']?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="category_item_list" class="wzy-subject-panel"></div>
        <ion-infinite-scroll id="category_item_list_scroll">
            <ion-infinite-scroll-content></ion-infinite-scroll-content>
        </ion-infinite-scroll>
    </ion-content>
</ion-tab>
<?php
$_current_tab = 'category';
include APP_PATH . "mp/view/aio/tabbar.php";
?>
</ion-tabs>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script_no_weixin.php";
?>
<script type="text/javascript">
    var subjectDetailUrl = '<?=url('mp/Aio/detail')?>';
    var subjectCategory = (function($){
        function createItemListBox(itemList) {
            var _html = '';
            for(var i = 0, len = itemList.length; i < len; i++) {
                var item = itemList[i];
                var _priceHtml = '';
                var _tagsHtml = '';
                if(item.category_names && item.category_names.length > 0){
                    _tagsHtml = '<div class="wzy-subject-row-tags">' +
                                    item.category_names.map(function(name){ return '<span>' + name + '</span>'; }).join('') +
                                '</div>';
                }
                _html += '<div class="wzy-subject-row" data-subject-id="' + item.id + '">' +
                            '<div class="wzy-subject-row-cover">' +
                                '<img src="' + item.imageUrl + '" alt="">' +
                            '</div>' +
                            '<div class="wzy-subject-row-body">' +
                                '<h3 class="wzy-subject-row-name"><a href="' + subjectDetailUrl + '?id=' + item.id + '">' + item.title + '</a></h3>' +
                                (item.subTitle ? '<p class="wzy-subject-row-sub">' + item.subTitle + '</p>' : '') +
                                _tagsHtml +
                                '<div class="wzy-subject-row-meta">' +
                                    '<span><b>' + item.items + '</b> 题</span>' +
                                    '<span><b>' + item.participants + '</b> 人已测</span>' +
                                '</div>' +
                            '</div>' +
                        '</div>';
            }
            return _html;
        }
        var _subjectCategoryId = 0;
        var _subjectName = '';
        var _curPage = 1;
        var _pageRows = 100;//5->100
        var _pageEnd = false;

        function getItemList(callback) {
            var itemList = [];
            $.ajax({
                type: 'POST',
                url: '<?=$category_url?>',
                data: {
                    categoryId: _subjectCategoryId,
                    name: _subjectName,
                    page: _curPage,
                    rows: _pageRows
                },
                dataType: 'json',
                success: function(result){
                    var rows = result.rows;
                    var pageEnd = result.page_end;
                    rows.forEach(function(v){
                        itemList.push({
                            id:v.id,
                            title:v.name,
                            subTitle:v.subtitle,
                            items:v.items,
                            currentPrice:v.current_price,
                            participants:v.participants,
                            imageUrl:v.image_url,
                            category_names:v.category_names
                        });
                    });
                    var _itemListBox_html = createItemListBox(itemList);
                    if(!_itemListBox_html && _curPage === 1){
                        _itemListBox_html = '<div class="wzy-empty">没有找到相关量表，换个关键词试试</div>';
                    }
                    $('#category_item_list').append(_itemListBox_html);
                    callback && callback(pageEnd);
                },
                error:function(){
                    TOAST.error("当前网络不可用，请检查网络！");
                    callback && callback(pageEnd);
                }
            });
        }
        function nomore(){
            //$('#category_item_list').append('<div class="text-center"><ion-note></ion-note></div>');
        }
        return {
            searchSubject(name){
                if(LOADING.isLoading()){
                    return;
                }
                _subjectName = name;
                _curPage = 1;
                _pageEnd = false;
                LOADING.show('正在加载').then(()=>{
                    $('#category_item_list').empty();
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
                _subjectCategoryId = id;
                _curPage = 1;
                _pageEnd = false;
                LOADING.show('正在加载').then(()=>{
                    $('#category_item_list').empty();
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
        $(document).on('ionChange', '#subject-searchbar', function(evt) {
            var name = evt.target.value;
            subjectCategory.searchSubject(name);
        });
        $(document).on('ionClear', '#subject-searchbar', function(evt) {
            subjectCategory.searchSubject('');
        });
        $('#category-chips').on('click', '.wzy-chip', function(){
            var $chip = $(this);
            if($chip.hasClass('is-active')){
                return false;
            }
            $('#category-chips .wzy-chip').removeClass('is-active');
            $chip.addClass('is-active');
            subjectCategory.searchCategory($chip.attr('data-category-id'));
            return false;
        });
        $('#category_item_list_scroll').on('ionInfinite', function(evt){
            //滚动加载，第一次进入才有效，切换类别无法后续触发该事件
            subjectCategory.loadMore(function(){
                evt.target.complete();
            });
        });
        /***************************************************************************************************/
        $(document).on('click', '#category_item_list .wzy-subject-row', function(e){
            var subjectId = $(this).data('subjectId');
            if(!subjectId){
                return false;
            }
            window.location.assign(GLOBAL.func.addUrlParam(subjectDetailUrl, 'id', subjectId));
            return false;
        });
        //////////////////////////////////////////////////////
        subjectCategory.searchSubject(<?=json_encode($name ?? '', JSON_UNESCAPED_UNICODE)?>);
    });
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>