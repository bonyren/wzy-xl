/**
 * 登录页交互。
 * 依赖 jQuery、easyui 的 form/textbox/passwordbox/messager 组件。
 */
(function ($) {
    'use strict';

    /**
     * 刷新验证码图片，避免浏览器缓存。
     */
    function refreshCaptcha() {
        var img = document.getElementById('login-captcha-img');
        if (!img) {
            return;
        }
        img.src = img.src.replace(/&salt=[0-9.]+/, '') + '&salt=' + Math.random();
    }

    /**
     * 校验并提交登录表单。采用网页提交以兼容微信浏览器。
     */
    function submit() {
        if (!$('#login-form').form('validate')) {
            return false;
        }
        $.messager.progress({ text: '处理中，请稍候...' });
        $('#login-form').submit();
    }

    $(function () {
        refreshCaptcha();
        $('.loader').fadeOut();

        $('#login-captcha-img').on('click', function () {
            refreshCaptcha();
            return false;
        });
        $('#login-submit').on('click', submit);
        $(document).on('keyup', function (event) {
            if (event.keyCode === 13) {
                submit();
            }
        });
        setTimeout(function () {
            $('#login_account').textbox('textbox').focus();
        }, 400);
    });
})(jQuery);
