<template>
<div class="row mb-3">
    <div class="col-md-12">
        <input type="text" class="w-100 form-control" v-model="receiptTitle" value="" name="title" placeholder="Название чека">
    </div>
</div>
<div class="row">
    <div class="col-md-6">
        <div class="row">          

            <div> Укажите работы, которые нужно добавить в чек Мой Налог</div> 

            <div v-for="(item, index) in items" class="workitem col-md-12">
                <div class="row">
                    <div class="col-md-1 text-center text-danger fw-bold mt-4">
                       
                       <button @click="delWork(index)" type="button" class="btn-close text-danger" aria-label="Close"></button>
                    </div>
                    <div class="col-md-10 col-offset-1">
                        <div class="row">
                            <div class="col-md-8">
                                <input type="text" class="w-100 form-control" v-model="item.name" value="" name="name[]" placeholder="Название работы">
                            </div>
                            <div class="col-md-4">
                                <input type="text" class="w-100 form-control" v-model="item.price" value="" name="price[]" placeholder="Цена работы">
                            </div>                                
                            <div class="col-md-7 mt-2">
                                <VueDatePicker :format="localizedFormat" 
                                locale="ru" v-model="item.date" 
                                name="date[]" placeholder="Укажите дату работы"
                                model-zone="utc"
                                value-zone="local"
                                 text-input  ></VueDatePicker>
                               
                            </div>
                            <div class="col-md-5 mt-3 text-center">
                                <div v-on:click="delWorkItem(index)" v-if="item.approvedReceiptUuid" class="text-danger delWorkItem">
                                    Удалить из Мой налог
                                </div>                                       
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-12 text-center">
                <button class="btn btn-primary mt-3" @click="addWork">Добавить ещё работу</button>
                <button type="button" @click="showModal = true"  v-on:click="importCsv" class="btn btn-primary ms-2 mt-3">Импортировать работы из CSV</button>
            </div>
        </div>
    </div>   

    <div class="col-md-6">
        <div class="row"> 
            <div class="col-md-8 receivedPayment">
                <label for=""receivedPayment> Введите сумму которая пришла на карту</label>
                <div><input type="text" v-model="receivedPayment" class="form-control" name="receivedPayment" placeholder="Введите сумму"></div>
            </div>          

            <div class="col-md-12 result">
                <h4>Результаты:</h4>
                <div v-html="resultHTML"></div>
                {{ nalogresult }}
            </div>                      
        </div>
    </div>
</div>
<div class="row mt-2">
    <div class="col-md-12 text-end">                
        <button type="button" v-on:click="sendNalog" :disabled="isButtonDisabledSendNalog" class="btn btn-primary ms-2">Отправить чеки в Мой налог</button>
        <button type="button" v-on:click="saveReceipt" :disabled="isButtonDisabledSave" class="btn btn-success ms-2">Сохранить чек</button>       
    </div>
</div>

    <!-- Модальное окно для загрузки CSV -->
    <div v-if="showModal" class="modal fade show" style="display: block; background: rgba(0,0,0,0.5)">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Импорт CSV файла</h5>
            <button type="button" class="btn-close" @click="showModal = false"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label for="csvFile" class="form-label">Выберите CSV файл</label>
              <input 
                type="file" 
                class="form-control" 
                id="csvFile" 
                accept=".csv,.xlsx,.xls,.txt"
                @change="handleFileUpload"
                ref="fileInput"
              >


<p class="text-sm text-gray-500">Поддерживаемые форматы: CSV, XLSX, XLS</p>

              <div v-if="error" class="text-danger mt-2">{{ error }}</div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" @click="showModal = false">Отмена</button>
            <button 
              type="button" 
              class="btn btn-primary" 
              @click="uploadFile"
              :disabled="!file || loading"
            >
              <span v-if="loading" class="spinner-border spinner-border-sm" role="status"></span>
              {{ loading ? 'Загрузка...' : 'Загрузить' }}
            </button>
          </div>
        </div>
      </div>
    </div>


</template>
<script setup>
// Example using a custom format function
import { ref } from 'vue';


//var date = new Date();

const format = (date) => {
  var date = new Date();

  const day = date.getDate();
  const month = (date.getMonth() + 1).toString().padStart(2, "0");//date.getMonth() + 1 ;
  const year = date.getFullYear();

  const hours = date.getHours();
  const minutes = date.getMinutes().toString().padStart(2, "0");


  //return `${day}.${month}.${year} ${hours}:${minutes}` ;
  
}
</script>
<script>
    export default {
        props: [
            'id_receipt',
        ],
        data() {
            return {
                localizedFormat: "dd-MM-yyyy HH:mm",
                testid: 0,
                items: [
                    {id:1, name:'',price:'',date:'', approvedReceiptUuid:''}
                ],
                itemsWithСommission: [
                    {id:1, name:'',price:'',date:'',approvedReceiptUuid:''}
                ],
                itemsCount: 1,
                receivedPayment: 0,
                resultHTML: '',
                isButtonDisabledSendNalog: true,
                isButtonDisabledSave: true,
                receiptTitle: '',
                sendData: {
                        data: this.items,
                        receivedPayment: this.receivedPayment,
                        receiptTitle: this.receiptTitle,
                },
                newReceipt: true,
                receiptId: 0,
                showModal: false,
                file: null,
                error: null,
                loading: false,
                
            };
        },
        methods: { 
            handleFileUpload(event) {
                this.error = null;
                const files = event.target.files;
                
                if (files.length === 0) {
                    return;
                }
                
                const file = files[0];
                const fileName = file.name;
                const fileExt = fileName.split('.').pop().toLowerCase();
                
                if (fileExt !== 'csv' && fileExt !== 'xlsx' && fileExt !== 'xls') {
                    this.error = 'Пожалуйста, выберите файл с расширением .csv';
                    this.file = null;
                    return;
                }
                
                this.file = file;
            },
            async uploadFile() {
                if (!this.file) {
                    this.error = 'Пожалуйста, выберите файл';
                    return;
                }
                
                this.loading = true;
                
                const formData = new FormData();
                formData.append('csv_file', this.file);
                formData.append('receipt_title', this.receiptTitle);
                formData.append('received_payment', this.receivedPayment);
                
                try {
                    const response = await axios.post('/import-csv', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    }
                    });
                    
                    this.$emit('csv-imported', response.data);

                    this.newReceipt = true;
                    this.receiptId = response.data.receiptId;                        
                    var getReceptData = response.data;
                    
                    this.items = getReceptData.data.data;
                    //this.receiptId = getReceptData.id;
                    this.receiptTitle = getReceptData.data.receiptTitle;
                    this.sendData.receiptTitle = getReceptData.data.receiptTitle;
                    //this.receivedPayment = getReceptData.receivedPayment;
                    //console.log(getReceptData.data.receiptTitle);
                    console.log(this.sendData);

                    this.showModal = false;
                    this.file = null;
                    this.$refs.fileInput.value = '';
                } catch (error) {
                    this.error = error.response?.data?.message || 'Произошла ошибка при загрузке файла';
                    console.error('Error uploading CSV:', error);
                } finally {
                    this.loading = false;
                }
            },            
            addWork() {
                this.itemsCount++;
                this.items.push({id: this.itemsCount, name: '', price: '',date:'',approvedReceiptUuid:''});                
            },
            delWork(index) {                
                this.items.splice(index,1);
            },
            getRecept(id) {
                axios.post('/get-receipt', {
                    id: id,
                }).then((response) => {
                 
                        this.newReceipt = false;
                        this.receiptId = response.data.receiptId;                        
                        var getReceptData = JSON.parse(response.data);
                        this.items = JSON.parse(getReceptData.data);
                        this.receiptId = getReceptData.id;
                        this.receiptTitle = getReceptData.title;
                        this.receivedPayment = getReceptData.receivedPayment;
                        console.log(getReceptData);
                    
                });                
            },
            saveReceipt() {
                
                this.sendData.data = this.items;
                this.sendData.receivedPayment = this.receivedPayment;
                this.sendData.receiptTitle = this.receiptTitle;

                axios.post('/save-receipt', {
                    data: this.sendData,
                    receiptType: this.newReceipt,
                    receiptId: this.receiptId,
                }).then((response) => {
                    if (response.data.status)
                    {
                        this.newReceipt = false;
                        this.receiptId = response.data.receiptId;     
                        if (document.location.pathname == '/add-receipt') {
                            document.location = '/receipt/'+response.data.receiptId;
                        }
                    }
                });
            },
            sendNalog() {
                this.sendData.data = this.itemsWithСommission;
                this.sendData.receivedPayment = this.receivedPayment;
                this.sendData.receiptTitle = this.receiptTitle;

                axios.post('/save-receipt/sendMoyNalog', {
                    data: this.sendData,
                    receiptType: this.newReceipt,
                    receiptId: this.receiptId,
                }).then((response) => {
                    if (response.data.status)
                    {
                        this.newReceipt = false;
                        this.receiptId = response.data.receiptId;     
                        //document.location = '/receipt/'+response.data.receiptId;                   
                    }
                });
            }, 
            delWorkItem(itemIndex) {
                if (this.items[itemIndex].approvedReceiptUuid != undefined)
                {
                    if (this.items[itemIndex].approvedReceiptUuid.length > 0)
                    {
                        console.log('Удаление чека: '+this.items[itemIndex].approvedReceiptUuid);
                        axios.get('/delReceiptItem/'+this.items[itemIndex].approvedReceiptUuid, {
                            data: this.sendData,
                            receiptType: this.newReceipt,
                            receiptId: this.receiptId,
                        }).then((response) => {
                            if (response.data.status)
                            {
                                this.newReceipt = false;
                                this.receiptId = response.data.receiptId;     
                                if (document.location.pathname == '/add-receipt') {
                                    document.location = '/receipt/'+response.data.receiptId;
                                }
                            }
                        });
                        
                    }
                }
            }
        },
        computed: {
            nalogresult() {
                var resultText = '';
                var allprice = 0;
                var count = 0;
                var debitcredit = 0;
                this.items.forEach(element => {
                                   
                    if (element.price.length>0)
                    {
                        count++;
                        //3 процента
                        var price = parseInt(element.price)-parseInt(element.price)*3/100;
                        allprice += price;                        
                    }
                });
                
                if (count>0)
                {
                    if (this.receivedPayment>0)
                    {
                        var raznica = this.receivedPayment - allprice;
                        debitcredit = raznica;
                    }
                }
                
                this.itemsWithСommission = new Array();

                this.items.forEach((element,key) => {
                    
                        if (element.price.length>0)
                        {                        
                            //3 процента
                            var price = parseInt(element.price)-parseInt(element.price)*3/100;
                            if (key == this.items.length-1)
                            {
                                resultText += "<div>"+element.name+' - '+(price+debitcredit).toFixed(2)+"</div>";
                                this.itemsWithСommission.push({id: element.id, name: element.name, price: (price+debitcredit).toFixed(2), date:element.date}); 
                                
                            } else {
                                resultText += "<div>"+element.name+' - '+(price.toFixed(2))+"</div>";
                                this.itemsWithСommission.push({id: element.id, name: element.name, price: (price).toFixed(2), date:element.date}); 
                            }
                        }
                    
                });

                if (count>0)
                {
                    if (this.receivedPayment>0)
                    {
                      resultText += "<hr><div>Разница: "+debitcredit+"</div>";
                    }

                    resultText += "<hr><div>Итого: "+allprice+"</div>";
                    this.isButtonDisabledSendNalog = false;
                    this.isButtonDisabledSave = false;
                } else {
                    this.isButtonDisabledSendNalog = true;
                    this.isButtonDisabledSave = true;
                }
                this.resultHTML = resultText;
                //return resultText;
            }
        },
        mounted() {
            //Формируем стандартное название чека при загрузке модуля
            var now = new Date();
            this.receiptTitle = 'Чек за '+String(now.getDate()).padStart(2, '0') + '.' +
            String(now.getMonth() + 1).padStart(2, '0') + '.' + now.getFullYear()+' '+now.getHours()+':'+String(now.getMinutes()).padStart(2, '0');
            console.log(this.id_receipt);
            if (!isNaN(parseInt(this.id_receipt)))
            {
                if (parseInt(this.id_receipt) != 0) {
                    this.newReceipt = false;
                    this.receiptId = parseInt(this.id_receipt);
                    this.getRecept(parseInt(this.id_receipt));

                }
            }
        }
    }
</script>
