<?php
use app\index\logic\Organization as OrganizationLogic;
?>
<ion-modal id="popupCustomerInfo" is-open="false">
    <ion-header class="wzy-topbar ion-no-border">
      <ion-toolbar>
        <ion-buttons slot="start">
          <ion-button size="small" fill="clear" onclick="document.getElementById('popupCustomerInfo').dismiss()">取消</ion-button>
        </ion-buttons>
        <ion-title><span class="wzy-topbar-title">个人信息</span></ion-title>
        <ion-buttons slot="end">
          <ion-button size="small" fill="clear" class="wzy-uc-save-btn" onclick="saveUserInfo()">保存</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content class="wzy-uc-modal-content">
        <p class="wzy-uc-modal-tip">完善信息后，咨询师可更准确地了解您的情况</p>
        <form id="form-user-popup" method="POST" enctype="application/x-www-form-urlencoded">
            <div class="wzy-uc-field-list">
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_real_name">姓名</label>
                    <ion-input id="uc_real_name" name="real_name" type="text" placeholder="请输入真实姓名" maxlength="16" required value="<?=$user['real_name']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_age">年龄</label>
                    <ion-input id="uc_age" name="age" type="number" placeholder="请输入您的年龄" min="1" max="120" required value="<?=$user['age']?>"></ion-input>
                </div>
                <?php
                if(!OrganizationLogic::I()->isEmpty()){
                ?>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_organization_id">所在组织</label>
                    <ion-select id="uc_organization_id" name="organization_id" placeholder="请选择所在的组织部门" cancel-text="取消" ok-text="确定" value="<?=$user['organization_id']?>">
                        <?php foreach($organizationDatas as $key=>$text){ ?>
                            <ion-select-option value="<?=$key?>"><?=$text?></ion-select-option>
                        <?php } ?>
                    </ion-select>
                </div>
                <?php
                }
                ?>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_profession">职业</label>
                    <ion-input id="uc_profession" name="profession" type="text" placeholder="请输入您的职业" maxlength="32" value="<?=$user['profession']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_company">工作单位</label>
                    <ion-input id="uc_company" name="company" type="text" placeholder="请输入您的工作单位" maxlength="32" value="<?=$user['company']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_job">工作岗位</label>
                    <ion-input id="uc_job" name="job" type="text" placeholder="请输入您的工作岗位" maxlength="32" value="<?=$user['job']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_work_age">工作年限</label>
                    <ion-input id="uc_work_age" name="work_age" type="number" placeholder="请输入您的工作年限" min="1" max="100" value="<?=$user['work_age']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_disease">疾病史</label>
                    <ion-input id="uc_disease" name="disease" type="text" placeholder="请输入您的疾病史" maxlength="100" value="<?=$user['disease']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_idcard">身份证</label>
                    <ion-input id="uc_idcard" name="idcard" type="text" placeholder="请输入您的身份证" maxlength="18" value="<?=$user['idcard']?>"></ion-input>
                </div>
                <div class="wzy-uc-field">
                    <label class="wzy-uc-field-label" for="uc_sex">性别</label>
                    <ion-select id="uc_sex" name="sex" placeholder="请选择" cancel-text="取消" ok-text="确定" value="<?=$user['sex']?>">
                        <ion-select-option value="1">男</ion-select-option>
                        <ion-select-option value="2">女</ion-select-option>
                    </ion-select>
                </div>
            </div>
        </form>
    </ion-content>
</ion-modal>
<script>
function popupUserInfo() {
    document.getElementById('popupCustomerInfo').present();
}
function closePopupUserInfo() {
    document.getElementById('popupCustomerInfo').dismiss();
}
function saveUserInfo() {
    var fields = $('#form-user-popup').serializeArray();
    var data = {};
    fields.forEach(function(v){
        data[v.name] = $.trim(v.value);
    });
    $.post('<?=url('mp/Ucenter/saveInfo')?>',data,function(res){
        if(!res.code){
            TOAST.error('保存失败 -  ' + res.msg);
        }else{
            TOAST.success('保存成功').then(()=>{
                closePopupUserInfo();
            });
        }
    },'json');
}
$(function() {
    $('#form-user-popup').submit(function(){
        saveUserInfo();
        return false;
    });
});
</script>
