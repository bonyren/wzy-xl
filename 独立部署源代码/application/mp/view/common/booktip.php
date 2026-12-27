<ion-modal id="appoint-book-tip" is-open="false">
    <ion-header class="ion-no-border">
      <ion-toolbar>
        <ion-title>预约说明</ion-title>
        <ion-buttons slot="end">
          <ion-button size="small" color="medium" fill="solid" onclick="document.getElementById('appoint-book-tip').dismiss()" strong="true">关闭</ion-button>
        </ion-buttons>
      </ion-toolbar>
    </ion-header>
    <ion-content id="appoint-book-tip-content">
        <div class="wzy-booktip">
            <?=systemSetting('appoint_tip')?>
        </div>
    </ion-content>
</ion-modal>
