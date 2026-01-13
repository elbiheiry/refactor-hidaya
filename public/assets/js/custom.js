/*change status*/
function changeStatus(url, status, id, rurl) {
    $(".loding_img").show();
    $.ajax({
        url: url,
        type: 'get',
        data: {
            'status': status,
            'id': id
        },
        success: function (res)
        {
            $(".loding_img").hide();
            if (res.status === 'success') 
            {
                notify('flaticon-alarm-1',res.label,res.msg,'success');
            }
            if (res.status === 'failed') 
            {
                notify('flaticon-alarm-1',res.label,res.msg,'danger');
            }
        },
        error: function (data) {
            $(".loding_img").hide();
            return false;
        }
    });
}
/*delete recored */
function deleteRecored(url, base_url,data) {
    $.ajax({
        url: url,
        type: 'delete',
        data: data,
        success: function (res) 
        {
            if (res.status === 'success') 
            {
                notify('flaticon-alarm-1',res.label,res.msg,'success');
            }
            if (res.status === 'failed') 
            {
                notify('flaticon-alarm-1',res.label,res.msg,'danger');
            } 
        },
        error: function (data) {
            return false;
        }
    });
}



function notify(fa_icon,title,message,type){    
    $.notify({
            icon: fa_icon,
            title: title,
            message: message,
    },{
            type: type,
            placement: {
                    from: "bottom",
                    align: "right"
            },
            time: 1000,
    });
}


