// Resolve postLTI.php relative to this script, so it works wherever bookMaker is mounted.
var postLTIUrl = new URL("../postLTI.php", document.currentScript.src).href;

function postLTI(ses,name){
console.log(ses)
var dfd = jQuery.Deferred();
$.post( `${postLTIUrl}?name=${name}`, {data:ses} ).done(function(result){

dfd.resolve(result)


});
//setTimeout(function(){dfd.resolve("made it")},5000);
 return dfd.promise();

}
