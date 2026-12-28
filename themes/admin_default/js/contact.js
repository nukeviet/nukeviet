/**
 * NukeViet Content Management System
 * @version 4.x
 * @author VINADES.,JSC <contact@vinades.vn>
 * @copyright (C) 2009-2021 VINADES.,JSC. All rights reserved
 * @license GNU/GPL version 2 or any later version
 * @see https://github.com/nukeviet The NukeViet CMS GitHub project
 */

function mark_as_unread() {
    $.ajax({
        type: "POST",
        url: window.location.href,
        cache: !1,
        data: "&mark=unread",
        dataType: "json"
    }).done(function(a) {
        "error" == a.status ? alert(a.mess) : window.location.href = a.mess
    });
    return !1
}

function mark_toogle_process() {
    $.ajax({
        type: "POST",
        url: window.location.href,
        cache: !1,
        data: "&mark=toogle_process",
        dataType: "json"
    }).done(function(a) {
        "error" == a.status ? alert(a.mess) : window.location.href = a.mess
    });
    return !1
}

function mark_as_processed(a, b) {
    $.ajax({
        type: "POST",
        url: window.location.href,
        cache: !1,
        data: "&mark=" + b + "&" + $(a).serialize(),
        dataType: "json"
    }).done(function(a) {
        "error" == a.status ? alert(a.mess) : window.location.href = "" != a.mess ? a.mess : window.location.href
    });
    return !1
}

function multimark(a, b) {
    "unread" != b && (b = "read");
    $.ajax({
        type: "POST",
        url: window.location.href,
        cache: !1,
        data: "&mark=" + b + "&" + $(a).serialize(),
        dataType: "json"
    }).done(function(a) {
        "error" == a.status ? alert(a.mess) : window.location.href = "" != a.mess ? a.mess : window.location.href
    });
    return !1
}

function nv_chang_status(a) {
    nv_settimeout_disable("change_status_" + a, 5E3);
    var b = $("#change_status_" + a).val();
    $.post(script_name + "?" + nv_lang_variable + "=" + nv_lang_data + "&" + nv_name_variable + "=" + nv_module_name + "&" + nv_fc_variable + "=change_status&nocache=" + (new Date).getTime(), "id=" + a + "&new_status=" + b, function(a) {
        "OK" != a && (alert(nv_is_change_act_confirm[2]), window.location.href = strHref)
    })
}

function nv_change_default(a, b) {
    var c = $("[data-is-default]").attr("data-is-default"),
        d = $("[data-not-default]").attr("data-not-default");
    if ($("em", b).is("." + c)) return !1;
    $.post(script_name + "?" + nv_lang_variable + "=" + nv_lang_data + "&" + nv_name_variable + "=" + nv_module_name + "&" + nv_fc_variable + "=change_default&nocache=" + (new Date).getTime(), "id=" + a, function(a) {
        "OK" == a && ($("." + c).removeClass(c).addClass(d), $("em", b).removeClass(d).addClass(c))
    });
    return !1
}

function nv_del_department(a) {
    confirm(nv_is_del_confirm[0]) && $.post(script_name + "?" + nv_lang_variable + "=" + nv_lang_data + "&" + nv_name_variable + "=" + nv_module_name + "&" + nv_fc_variable + "=del_department&nocache=" + (new Date).getTime(), "id=" + a, function(a) {
        "OK" == a ? window.location.href = strHref : alert(nv_is_del_confirm[2])
    });
    return !1
}

function nv_del_submit(a, b) {
    var form = $(a);
    var ids = new Array();
    form.find('input[name="' + b + '"]:checked').each(function() {
        ids.push($(this).val());
    });
    if (ids.length < 1) {
        return !1;
    }
    confirm(nv_is_del_confirm[0]) && $.ajax({
        type: 'POST',
        url: script_name + '?' + nv_lang_variable + '=' + nv_lang_data + '&' + nv_name_variable + '=' + nv_module_name + '&' + nv_fc_variable + '=del&nocache=' + new Date().getTime(),
        data: {
            checkss: form.data('checkss'),
            t: 2,
            sends: ids
        },
        dataType: 'json',
        cache: false,
        success: function(respon) {
            if (respon.status !== 'ok') {
                alert(respon.mess);
                return;
            }
            window.location.href = respon.redirect;
        },
        error: function(jqXHR, textStatus, errorThrown) {
            alert('Request Error!!!');
            console.log(jqXHR, textStatus, errorThrown);
        }
    });
}

function nv_delall_submit(btn) {
    var form = $(btn).closest('form');
    confirm(nv_is_del_confirm[0]) && $.ajax({
        type: 'POST',
        url: script_name + '?' + nv_lang_variable + '=' + nv_lang_data + '&' + nv_name_variable + '=' + nv_module_name + '&' + nv_fc_variable + '=del&nocache=' + new Date().getTime(),
        data: {
            checkss: form.data('checkss'),
            t: 3,
        },
        dataType: 'json',
        cache: false,
        success: function(respon) {
            if (respon.status !== 'ok') {
                alert(respon.mess);
                return;
            }
            window.location.href = respon.redirect;
        },
        error: function(jqXHR, textStatus, errorThrown) {
            alert('Request Error!!!');
            console.log(jqXHR, textStatus, errorThrown);
        }
    });
}

function nv_del_mess(a, checkss) {
    confirm(nv_is_del_confirm[0]) && $.ajax({
        type: 'POST',
        url: script_name + '?' + nv_lang_variable + '=' + nv_lang_data + '&' + nv_name_variable + '=' + nv_module_name + '&' + nv_fc_variable + '=del&nocache=' + new Date().getTime(),
        data: {
            checkss: checkss,
            t: 1,
            id: a
        },
        dataType: 'json',
        cache: false,
        success: function(respon) {
            if (respon.status !== 'ok') {
                alert(respon.mess);
                return;
            }
            window.location.href = respon.redirect;
        },
        error: function(jqXHR, textStatus, errorThrown) {
            alert('Request Error!!!');
            console.log(jqXHR, textStatus, errorThrown);
        }
    });
}

function nv_chang_weight(a) {
    nv_settimeout_disable("change_weight_" + a, 5E3);
    var b = $("#change_weight_" + a).val();
    $.post(script_name + "?" + nv_lang_variable + "=" + nv_lang_data + "&" + nv_name_variable + "=" + nv_module_name + "&" + nv_fc_variable + "=change_weight&nocache=" + (new Date).getTime(), "id=" + a + "&new_weight=" + b, function(a) {
        "OK" != a.split("_")[0] ? alert(nv_is_change_act_confirm[2]) : window.location.href = window.location.href
    })
}

function get_alias(a) {
    var b = strip_tags(document.getElementById("idfull_name").value);
    "" != b && $.post(script_name + "?" + nv_lang_variable + "=" + nv_lang_data + "&" + nv_name_variable + "=" + nv_module_name + "&" + nv_fc_variable + "=alias&nocache=" + (new Date).getTime(), "title=" + encodeURIComponent(b) + "&id=" + a, function(a) {
        "" != a ? document.getElementById("idalias").value = a : document.getElementById("idalias").value = ""
    });
    return !1
};

function nv_open_file($_this) {
    var area = $_this.data('area');
    var path = $_this.data('path');
    var currentpath = $_this.data('currentpath');
    var type = $_this.data('type');
    nv_open_browse(script_name + '?' + nv_name_variable + "=upload&popup=1&area=" + area + "&path=" + path + "&currentpath=" + currentpath + "&type=" + type, "NVImg", 850, 500, "resizable=no,scrollbars=no,toolbar=no,location=no,status=no");
    return false;
}

$(document).ready(function() {
    // Nội dung liên hệ ngoài site gửi về nằm trong iframe sandbox
    $('iframe.contact-content-isolated').each(function() {
        var frame = this;

        function fitHeight() {
            var doc = frame.contentDocument;
            if (!doc || !doc.body) {
                return;
            }
            frame.style.height = '0';
            // Giới hạn chiều cao, nội dung dài hơn thì cuộn trong khung
            frame.style.height = Math.min(Math.max(doc.documentElement.scrollHeight, 40), 3000) + 'px';
        }

        function setup() {
            // Luôn mở tab mới đối với liên kết
            $('a[href], area[href]', frame.contentDocument).each(function() {
                $(this).attr({
                    target: '_blank',
                    rel: 'noopener noreferrer nofollow',
                    title: this.href
                });
            });
            fitHeight();
        }

        $(frame).on('load', setup);
        $(window).on('resize', fitHeight);
        if (frame.contentDocument && frame.contentDocument.readyState === 'complete') {
            setup();
        }
    });

    $('#departmentid').change(function() {
        window.location.href = script_name + "?" + nv_lang_variable + "=" + nv_lang_data + "&" + nv_name_variable + "=" + nv_module_name + "&" + nv_fc_variable + "=supporter&departmentid=" + $(this).val();
    });
});
