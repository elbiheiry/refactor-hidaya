var app = require('express')();
var http = require('http').Server(app);
var io = require('socket.io')(http, {pingInterval: 5000, pingTimeout: 3000, cookie: false});
var request = require('request');
var mysql = require('mysql');
const fs = require('fs');
var async = require('async');
const {base64encode, base64decode} = require('nodejs-base64');
const Promise = require('promise');
var dateTime = require('node-datetime');
var bodyParser = require('body-parser')
app.use( bodyParser.json() );       // to support JSON-encoded bodies
app.use(bodyParser.urlencoded({     // to support URL-encoded bodies
  extended: false
}));

var basepath = "https://hdaya.app/";
var sockets = {};
var onlineUser = [];

http.listen(9142, function () {
    console.log('listening on *:9142');
});

// demo.dev9server.com
var con = mysql.createConnection({
 host: "localhost",
 user: "admin",
 password: "<5yD@2pvlE@1%g40RXrSH3>",
 database: "hidaya_app"
 });


//Rakesh's localhost
/*var con = mysql.createConnection({
    host: "localhost",
    user: "root",
    password: "root",
    database: "hidaya"
});*/

con.connect(function (err) {
    if (err)
        throw err;
    console.log("Connected Successfully!");
});

app.get('/socket_file', function (req, res) {
    console.log(req);
    res.sendFile(__dirname + '/chat.html');
});

io.on('connection', function (socket) {
    var device_id = socket.handshake.query.device_id;
    var user_id = socket.handshake.query.user_id;

    //console.log("user_id", user_id);
    if (onlineUser.indexOf(user_id) === -1) {
        onlineUser.push(user_id);
    }
    console.log("onlineUser", onlineUser);
    var newobj = {};
    newobj[device_id] = socket;
    var uid = user_id;
    if (sockets[uid] === undefined) {
        sockets[uid] = [];
    }
    sockets[uid].push(newobj);

    // Check user status
    /*socket.on('check_user_status', function (data) {
        var message = {};
        var blocked_qry = "SELECT users.id as user_id,status, (SELECT count(*) FROM user_block where user_id=users.id and other_id=" + data.other_user_id + ") as is_blocked_by_me, (SELECT count(*) FROM user_block where user_id=" + data.other_user_id + " and other_id=users.id) as is_blocked FROM users where id=" + data.user_id;
        con.query(blocked_qry, function (err, result) {
            if (err) {
                message = {"status": false, "code": 400, "responseData": [], "requestData": data, "msg": "Something went wrong. Try again"};
            } else {
                getUserStatus(data.other_user_id).then(function (response) {
                    message = {"status": true, "code": 200, "responseData": {
                            "is_blocked": (result[0].is_blocked >= 1) ? true : false, "is_blocked_by_me": (result[0].is_blocked_by_me >= 1) ? true : false, "other_user_id": data.other_user_id, "other_user_status": response, "status": result[0].status, "user_id": data.user_id
                        }, "requestData": data, "msg": "User status"};
                    //console.log("final data to emit", message);
                    socket.emit('check_user_status_response', message);
                });
            }
        });
    });*/
    socket.on('send_dua_time', function (data) {
        var message = {};
        var dt = dateTime.create();
        var datetime = dt.format('Y-m-d H:M:S');
        var select_sql = "SELECT COUNT(*) FROM dua_durations where user_id=" + data.user_id + " and dua_subcategory_id=" + data.media_id;
        con.query(select_sql, function (err, result) {
            if (err)
                throw err;
            console.log("already exist length==", result.length);
            if (result.length <= 0) {
                var insert_sql = "INSERT INTO `dua_durations` (user_id, dua_subcategory_id, duration, created_at,updated_at) VALUES (" + data.user_id + "," + data.media_id + ","+data.duration+",'" + datetime + "','" + datetime + "')";
                con.query(insert_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in insert condition');
                    }
                })
            } else {
                id = result[0].id;
                //update updated_at time
                var update_sql = "UPDATE `dua_durations` set duration=" + data.duration + ",'updated_at='" + datetime + "' where id = " + id;
                con.query(update_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in update condition');
                    }
                })
            }
        });
    });

    socket.on('send_anasheed_time', function (data) {
        console.log("send_anasheed_time==", data);
        var message = {};
        var dt = dateTime.create();
        var datetime = dt.format('Y-m-d H:M:S');
        var select_sql = "SELECT id FROM song_durations where user_id=" + data.user_id + " and song_id=" + data.media_id;
        con.query(select_sql, function (err, result) {
            if (err)
                throw err;
            console.log("already exist length==", result.length);
            if (result.length <= 0) {
                var insert_sql = "INSERT INTO `song_durations` (user_id, song_id, duration, created_at,updated_at) VALUES (" + data.user_id + "," + data.media_id + ","+data.duration+",'" + datetime + "','" + datetime + "')";
                con.query(insert_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in insert condition');
                    }
                })
            } else {
                id = result[0].id;
                //update updated_at time
                var update_sql = "UPDATE `song_durations` set duration=" + data.duration + ",updated_at='" + datetime + "' where id = " + id;
                con.query(update_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in update condition');
                    }
                })
            }
        });
    });

    socket.on('send_video_time', function (data) {
        console.log("send_video_time==", data);
        var message = {};
        var dt = dateTime.create();
        var datetime = dt.format('Y-m-d H:M:S');
        var select_sql = "SELECT id FROM video_durations where user_id=" + data.user_id + " and video_id=" + data.media_id;
        con.query(select_sql, function (err, result) {
            if (err)
                throw err;
            console.log("already exist length==", result.length);
            if (result.length <= 0) {
                var insert_sql = "INSERT INTO `video_durations` (user_id, video_id, duration, created_at,updated_at) VALUES (" + data.user_id + "," + data.media_id + ","+data.duration+",'" + datetime + "','" + datetime + "')";
                con.query(insert_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in insert condition');
                    }
                })
            } else {
                id = result[0].id;
                //update updated_at time
                var update_sql = "UPDATE `video_durations` set duration=" + data.duration + ",updated_at='" + datetime + "' where id = " + id;
                con.query(update_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in update condition');
                    }
                })
            }
        });
    });

    socket.on('send_quran_streaming_time', function (data) {
        console.log("send_quran_streaming_time==", data);
        var message = {};
        var dt = dateTime.create();
        var datetime = dt.format('Y-m-d H:M:S');
        var select_sql = "SELECT id FROM reciter_chapter_durations where user_id=" + data.user_id + " and reciter_chapter_id=" + data.media_id;
        con.query(select_sql, function (err, result) {
            if (err)
                throw err;
            console.log("already exist length==", result.length);
            if (result.length <= 0) {
                var insert_sql = "INSERT INTO `reciter_chapter_durations` (user_id, reciter_chapter_id, cell_number, duration, created_at,updated_at) VALUES (" + data.user_id + "," + data.media_id + ","+data.cell_number+","+data.duration+",'" + datetime + "','" + datetime + "')";
                con.query(insert_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in insert condition');
                    }
                })
            } else {
                id = result[0].id;
                //update updated_at time
                var update_sql = "UPDATE `reciter_chapter_durations` set cell_number=" + data.cell_number + ",duration=" + data.duration + ",updated_at='" + datetime + "' where id = " + id;
                con.query(update_sql, function (err, result) {
                    if (err)
                        throw err;
                    else {
                        console.log('in update condition');
                    }
                })
            }
        });
    });

});
