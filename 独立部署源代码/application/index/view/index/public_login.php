<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <meta name="renderer" content="Blink|webkit">
    <meta http-equiv="X-UA-Compatible" content="IE=EmulateIE9">
    <meta name="author" content="szsupernan">
    <title><?=systemSetting('general_site_title')?></title>
    <?php
    include APP_PATH . "index" . DS . "view" . DS . "common" . DS . "head.php";
    include APP_PATH . "index" . DS . "view" . DS . "common" . DS . "js.php";
    ?>
    <script type="text/javascript" src="/static/js/app/login.js?<?=STATIC_VER?>"></script>
</head>
<body class="login-page">
    <div class="login-nature" aria-hidden="true">
        <span class="login-nature__cloud login-nature__cloud--one"></span>
        <span class="login-nature__cloud login-nature__cloud--two"></span>
        <svg class="login-nature__hills" viewBox="0 0 1440 300" preserveAspectRatio="none">
            <path class="login-nature__hill login-nature__hill--far" d="M0 150 C180 90 340 190 540 145 C740 100 900 180 1100 135 C1280 95 1380 175 1440 150 L1440 300 L0 300 Z"></path>
            <path class="login-nature__hill login-nature__hill--near" d="M0 205 C220 155 400 245 640 198 C860 155 1030 235 1240 195 C1350 175 1410 215 1440 200 L1440 300 L0 300 Z"></path>
        </svg>
    </div>
    <div class="login-glow" aria-hidden="true"></div>
    <div class="loader"></div>
    <main class="login-scene">
        <div class="login-scene__inner">
            <section class="login-intro">
                <div class="login-intro__brand">
                    <img src="<?=systemSetting('general_organisation_logo')?>" alt="">
                    <span><?=systemSetting('general_organisation_name')?></span>
                </div>
                <h1 class="login-intro__title">让心被听见，<br>让陪伴继续。</h1>
                <p class="login-intro__desc">欢迎回来。登录后，继续你的每一次倾听与陪伴。</p>
                <div class="login-vitals" aria-hidden="true">
                    <div class="login-vitals__head">
                    </div>
                    <svg class="login-vitals__wave" viewBox="0 0 320 44" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="loginWaveGradient" x1="0" y1="0" x2="1" y2="0">
                                <stop offset="0%" stop-color="#5FD3A6" stop-opacity="0"></stop>
                                <stop offset="40%" stop-color="#1E9E76"></stop>
                                <stop offset="75%" stop-color="#F5A45F"></stop>
                                <stop offset="100%" stop-color="#F5A45F" stop-opacity="0"></stop>
                            </linearGradient>
                        </defs>
                        <path class="login-vitals__wave-track" d="M0 22 H44 C52 22 56 6 64 6 C72 6 76 38 84 38 C92 38 96 15 104 15 C112 15 116 22 124 22 H180 C188 22 192 8 200 8 C208 8 212 36 220 36 C228 36 232 17 240 17 C248 17 252 22 260 22 H320" pathLength="1000"></path>
                        <path class="login-vitals__wave-line" d="M0 22 H44 C52 22 56 6 64 6 C72 6 76 38 84 38 C92 38 96 15 104 15 C112 15 116 22 124 22 H180 C188 22 192 8 200 8 C208 8 212 36 220 36 C228 36 232 17 240 17 C248 17 252 22 260 22 H320" pathLength="1000"></path>
                    </svg>
                    <p class="login-vitals__note">倾听，从一次平稳的呼吸开始</p>
                </div>
            </section>
            <section class="login-card">
                <h2 class="login-card__title">账号登录</h2>
                <form id="login-form" action="<?=$urls['login']?>" method="post">
                    <div class="login-field">
                        <input class="easyui-textbox" id="login_account" name="username" data-options="required:true, validateOnCreate:false,
                            label:'用户名',
                            validType:{length:[2,20]},
                            tipPosition:'bottom',
                            width:'100%',
                            labelWidth:80
                            ">
                    </div>
                    <div class="login-field">
                        <input class="easyui-passwordbox" id="login_password" name="password" data-options="required:true, validateOnCreate:false,
                            label:'密码',
                            validType:{length:[6,20]},
                            tipPosition:'bottom',
                            checkInterval:50,
                            width:'100%',
                            labelWidth:80
                            ">
                    </div>
                    <?php if($login_captcha_enable){ ?>
                    <div class="login-field login-captcha">
                        <input class="easyui-textbox" id="login_captcha" name="captcha" data-options="required:true, validateOnCreate:false,
                            label:'验证码',
                            validType:{length:[4,4]},
                            tipPosition:'bottom',
                            width:'60%',
                            labelWidth:80" />
                        <div class="d-inline-block text-right" style="width: 40%;">
                            <img id="login-captcha-img" class="login-captcha-img" src="<?=$urls['captcha']?>" title="刷新验证码" alt="验证码">
                        </div>
                    </div>
                    <?php } ?>
                    <div class="login-remember">
                        <input class="easyui-checkbox" name="auto_login" value="1" data-options="label:'自动登录',labelPosition:'after'">
                    </div>
                    <button type="button" id="login-submit" class="login-submit">登录</button>
                </form>
                <div class="login-card__support">
                    测试账号 用户名 <strong>test</strong> 密码 <strong>123456</strong><br>
                    意向咨询 微信 <strong>wzyer_com</strong> 邮件 <a href="mailto:wzycoding@qq.com">wzycoding@qq.com</a>
                </div>
            </section>
        </div>
    </main>
    <?php
    include APP_PATH . "index" . DS . "view" . DS . "common" . DS . "foot.php";
    ?>
    <footer class="copyright">
        <span>Powered by 《为之易心理健康系统》</span><a href="https://beian.miit.gov.cn" target="_blank"><?=systemSetting('general_site_beian')?></a>
    </footer>
</body>
</html>
