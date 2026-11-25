function openModal(details, type){
document.getElementById("modalDetails").innerHTML = details + `
<input type="hidden" id="transferType" value="${type}">
`;

new bootstrap.Modal(document.getElementById('confirmModal')).show();
}

function showBrinksModal(){

if(
!document.getElementById('b_acc').value ||
!document.getElementById('b_name').value ||
!document.getElementById('b_amount').value
){
alert("Please fill all Brinks transfer fields");
return;
}

openModal(`
<p><strong>Name:</strong> ${document.getElementById('b_name').value}</p>
<p><strong>Account No:</strong> ${document.getElementById('b_acc').value}</p>
<p><strong>Bank:</strong> Brinks Bank</p>
<p><strong>Amount:</strong> ${document.getElementById('b_amount').value}</p>
<p><strong>Remark:</strong> ${document.getElementById('b_remark').value}</p>
`, 'brinks');
}

function showOtherModal(){

if(
!document.getElementById('obank').value ||
!document.getElementById('o_acc').value ||
!document.getElementById('o_name').value ||
!document.getElementById('o_amount').value
){
alert("Please fill all Other Bank fields");
return;
}

openModal(`
<p><strong>Name:</strong> ${document.getElementById('o_name').value}</p>
<p><strong>Account No:</strong> ${document.getElementById('o_acc').value}</p>
<p><strong>Bank:</strong> ${document.getElementById('obank').value}</p>
<p><strong>Amount:</strong> ${document.getElementById('o_amount').value}</p>
<p><strong>Remark:</strong> ${document.getElementById('o_remark').value}</p>
`, 'other');
}

function showIntModal(){

if(
!document.getElementById('i_bank').value ||
!document.getElementById('country').value ||
!document.getElementById('swift').value ||
!document.getElementById('beneficiary').value ||
!document.getElementById('iban').value ||
!document.getElementById('bankaddress').value ||
!document.getElementById('i_amount').value
){
alert("Please fill all International transfer fields");
return;
}

openModal(`
<p><strong>Beneficiary:</strong> ${document.getElementById('beneficiary').value}</p>
<p><strong>Receiver Bank:</strong> ${document.getElementById('i_bank').value}</p>
<p><strong>Country:</strong> ${document.getElementById('country').value}</p>
<p><strong>SWIFT:</strong> ${document.getElementById('swift').value}</p>
<p><strong>IBAN:</strong> ${document.getElementById('iban').value}</p>
<p><strong>Bank Address:</strong> ${document.getElementById('bankaddress').value}</p>
<p><strong>Amount:</strong> ${document.getElementById('i_amount').value}</p>
<p><strong>Remark:</strong> ${document.getElementById('i_remark').value}</p>
`, 'international');
}

document.addEventListener("click", function(e){

if(e.target.textContent.trim() === "Continue"){

let transferTypeField = document.getElementById("transferType");

if(!transferTypeField){
alert("Transfer type missing");
return;
}

let type = transferTypeField.value;

let formData = new FormData();

if(type === "brinks"){
formData.append("transfer_type","Brinks Bank");
formData.append("bank_name","Brinks Bank");
formData.append("account_name",document.getElementById("b_name").value);
formData.append("account_number",document.getElementById("b_acc").value);
formData.append("amount",document.getElementById("b_amount").value);
formData.append("remark",document.getElementById("b_remark").value);
}

if(type === "other"){
formData.append("transfer_type","Other Bank");
formData.append("bank_name",document.getElementById("obank").value);
formData.append("account_name",document.getElementById("o_name").value);
formData.append("account_number",document.getElementById("o_acc").value);
formData.append("amount",document.getElementById("o_amount").value);
formData.append("remark",document.getElementById("o_remark").value);
}

if(type === "international"){
formData.append("transfer_type","International");
formData.append("bank_name",document.getElementById("i_bank").value);
formData.append("country",document.getElementById("country").value);
formData.append("swift_code",document.getElementById("swift").value);
formData.append("account_name",document.getElementById("beneficiary").value);
formData.append("account_number",document.getElementById("iban").value);
formData.append("bank_address",document.getElementById("bankaddress").value);
formData.append("amount",document.getElementById("i_amount").value);
formData.append("remark",document.getElementById("i_remark").value);
}

fetch("transfer_process.php", {
method:"POST",
body:formData
})
.then(res => res.text())
.then(data => {

if(data.includes("transfer_status.php")){
window.location.href = data;
}else{
alert(data);
}

});

}

});

// refresh dashboard automatically after successful transfer
function refreshAfterSuccess(){
setTimeout(function(){
window.location.reload();
}, 1500);
}