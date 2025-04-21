<template>
    <div class="row">
        <div class="col-md-12">
            Список чеков:
            <div class="row">
                <div class="col-md-6">                    
                        <div class="row mt-2" v-for="(item, index) in loaddata">                            
                                <div class="col-md-1">{{ index+1 }}</div>
                                <div class="col-md-9"><a :href="'/receipt/'+ item.id">{{ item.title }}</a> <span v-on:click="delReceipt(item.id)" class="text-danger delReceiptLink">Удалить</span></div>
                                
                        </div>                    
                </div>
            </div>
            <div class="row">                
                <div class="col-md-12">
                    <div class="row mt-5">
                        <div class="col-md-6 text-start"><button type="button" v-on:click="loadReceipts()" class="btn btn-primary">Обновить чеки</button></div>
                        <div class="col-md-6 text-end"><a href="/add-receipt"><button type="button" class="btn btn-primary">Создать чек</button></a></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
    export default {
        data() {
            return {
                items: [
                    {id:1, name:'',price:'',date:''}
                ],
                itemsCount: 1,
                receivedPayment: '',
                resultHTML: '',
                loaddata: '',
            };
        },
        methods: {

            loadReceipts() {
                this.getData('/get-receipts');           
            },
            getData(url,method = 'post') {          
                if (method == 'post')
                {
                    const response = axios.post(url,'',{
                        headers: {
                            'Content-Type': 'application/json'
                        }
                    }).then((response) => {
                    
                        this.loaddata = JSON.parse(response.data);
                        console.log(this.loaddata);
                    });
                } else {
                    const response = axios.get(url,'',{
                        headers: {
                            'Content-Type': 'application/json'
                        }
                    }).then((response) => {                   
                        this.loadReceipts();
                    });                    
                }
                
            },
            delReceipt(id) {
                this.getData('/del-receipt/'+id,'get'); 
                
            }
        },
        mounted() {
            this.loadReceipts();
        },
    }
</script>