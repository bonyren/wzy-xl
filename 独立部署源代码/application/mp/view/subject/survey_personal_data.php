<?php
include APP_PATH . "mp" . DS . "view" . DS . "common" . DS . "header.php";
?>
<ion-app>
<ion-header class="wzy-topbar ion-no-border">
    <ion-toolbar>
        <ion-buttons slot="start" id="nav-top-buttons">
            <ion-button size="small" href="javascript:window.history.back();"><ion-icon slot="start" name="chevron-back-outline"></ion-icon>后退</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">普查信息</span></ion-title>
        <ion-buttons slot="end">
            <ion-button size="small" href="<?=$_home_url?>"><ion-icon slot="start" name="home-outline"></ion-icon>首页</ion-button>
        </ion-buttons>
    </ion-toolbar>
</ion-header>
<ion-content id="page-survey-personal">
    <section class="wzy-spd-hero">
        <div class="wzy-spd-cover">
            <ion-img alt="<?=htmlspecialchars($name)?>" src="<?=generateThumbnailUrl($banner, 560, '/static/mp.ionic/img/empty-default.jpg')?>"></ion-img>
            <div class="wzy-spd-cover-scrim"></div>
            <div class="wzy-spd-cover-meta">
                <span class="wzy-spd-chip"><ion-icon name="alarm-outline"></ion-icon><?=$costTime?> 分钟</span>
                <span class="wzy-spd-chip"><ion-icon name="list-outline"></ion-icon><?=$subjectCount?> 个量表</span>
            </div>
        </div>
        <div class="wzy-spd-card">
            <h1 class="wzy-spd-title"><?=$name?></h1>
            <div class="wzy-spd-desc"><?=$description?></div>
        </div>
    </section>
    <section class="wzy-spd-card wzy-spd-form-card">
        <div class="wzy-spd-form-head">
            <h2 class="wzy-spd-form-title">请录入测评者信息</h2>
            <p class="wzy-spd-form-sub">填写真实信息，便于建立你的心理档案</p>
        </div>
        <form id="personal-data-form" method="POST" enctype="application/x-www-form-urlencoded" action="<?=$submitUrl?>">
            <div class="wzy-spd-field-list">
                <!--姓名-->
                <?php if(in_array('name', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">姓名</label>
                    <ion-input name="formData[name]" type="text" placeholder="请输入真实姓名" maxlength="16" required="true" value="<?=$personal_data['name']?>"></ion-input>
                </div>
                <?php } ?>
                <!--性别-->
                <?php if(in_array('sex', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">性别</label>
                    <ion-select name="formData[sex]" placeholder="请选择" value="<?=$personal_data['sex']?>" cancel-text="取消" ok-text="确定">
                        <ion-select-option value="1">男</ion-select-option>
                        <ion-select-option value="0">女</ion-select-option>
                    </ion-select>
                </div>
                <?php } ?>
                <!--年龄-->
                <?php if(in_array('age', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">年龄</label>
                    <ion-input name="formData[age]" type="number" placeholder="请输入您的年龄" min="1" max="120" required="true" value="<?=$personal_data['age']?>"></ion-input>
                </div>
                <?php } ?>
                <!--手机-->
                <?php if(in_array('mobile', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">手机号</label>
                    <ion-input name="formData[mobile]" type="text" placeholder="请输入手机号码" maxlength="20" required="true" value="<?=$personal_data['mobile']?>"></ion-input>
                </div>
                <?php } ?>
                <!--地址-->
                <?php if(in_array('address', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">地址</label>
                    <ion-textarea name="formData[address]" placeholder="请输入地址" maxlength="100" required="true" value="<?=$personal_data['address']?>"></ion-textarea>
                </div>
                <?php } ?>
                <!--组织-->
                <?php if(in_array('organization', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">组织</label>
                    <ion-select name="formData[organization]" placeholder="请选择所在的组织部门" value="<?=$personal_data['organization']?>" cancel-text="取消" ok-text="确定">
                        <?php foreach($surveyOrganizationDatas as $key=>$text){ ?>
                            <ion-select-option value="<?=$key?>"><?=$text?></ion-select-option>
                        <?php } ?>
                    </ion-select>
                </div>
                <?php } ?>
                <!--身份证-->
                <?php if(in_array('id_card', $cfg_personal_data)){ ?>
                <div class="wzy-spd-field">
                    <label class="wzy-spd-field-label">身份证</label>
                    <ion-input name="formData[id_card]" type="text" placeholder="请输入身份证号码" maxlength="20" pattern="^(\d{18}|\d{15}|\d{17}x)$" required="true" value="<?=$personal_data['id_card']?>"></ion-input>
                </div>
                <?php } ?>
            </div>
        </form>
    </section>
</ion-content>
<ion-footer class="wzy-action-footer">
    <ion-toolbar>
        <div class="wzy-action-bar">
            <div class="wzy-action-main" style="margin-left: 0;">
                <ion-button id="submitBtn" class="wzy-btn-primary" fill="solid" form="personal-data-form" type="submit">开始普查测评</ion-button>
            </div>
        </div>
    </ion-toolbar>
</ion-footer>
</ion-app>
<?php
include APP_PATH . "mp/view/common/script.php";
?>
<script src="/static/jquery.validation/1.14.0/jquery.validate.min.js" charset="UTF-8"></script>
<script src="/static/jquery.validation/1.14.0/validate-methods.js" charset="UTF-8"></script>
<script src="/static/jquery.validation/1.14.0/messages_zh.min.js" charset="UTF-8"></script>
<script type="text/javascript">
    /*
    $(function(){
        $('#submitBtn').on('click', function(e){
            $('#personal-data-form').submit();
            return false;
        });
    });*/
</script>
<?php
include APP_PATH . "mp/view/common/footer.php";
?>