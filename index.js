{let e=[`status`,`fields`],t=(e,n)=>{if(!e||typeof e!=`object`)return null;let r=e.computed?.[n];if(r)return typeof r==`function`?r:r.get;for(let r of[...e.mixins??[]].reverse()){let e=t(r,n);if(e)return e}return t(e.extends,n)},n=e=>e==null||e===``||e===!1||typeof e==`object`&&Object.keys(e).length===0?``:JSON.stringify(e),r=n=>{let r=t(n,`items`),i=t(n,`batchEditingButtons`);return{extends:n,props:{batchActions:{type:Object,default:()=>({})}},computed:{batchEditingButtons(){let t=i?.call(this)??[];if(this.hasBatchActions===!1)return t;let n=this.selected.length,r=e=>n===0||this.isProcessing===!0||this.batchSelection.some(t=>this.allowsBatch(t,e)===!1),a=[],o=t.find(e=>e.icon===`trash`),s=t.find(e=>e.icon===`cancel`);o&&this.items.some(e=>this.allowsBatch(e,`delete`))&&a.push({...o,disabled:r(`delete`)});for(let t of e){let e=this.batchActions[t];e&&a.push({disabled:r(t),icon:e.icon,text:`${e.label} (${n})`,theme:e.theme,click:()=>this.openBatchDialog(t),responsive:!0})}return s&&a.push(s),a},batchSelection(){return this.items.filter(e=>this.selected.includes(e.id))},hasBatchActions(){return e.some(e=>!!this.batchActions?.[e])},items(){let t=r?.call(this)??[];return this.hasBatchActions===!1?t:t.map(t=>({...t,selectable:this.isSelecting===!0&&[`delete`,...e].some(e=>this.allowsBatch(t,e))}))}},methods:{allowsBatch(e,t){let n=e.permissions??{};switch(t){case`delete`:return this.batchActions.delete===!0&&n.delete===!0&&this.state.pagination.total>(this.min??0);case`status`:return!!this.batchActions.status&&n.changeStatus===!0;case`fields`:return!!this.batchActions.fields&&n.update===!0;default:return!1}},openBatchDialog(e){if(this.selected.length!==0)return this.$panel.dialog.open(`${this.endpoints.field}/batch/${e}`,{query:{ids:JSON.stringify(this.selected)},on:{closed:()=>this.refresh(),success:e=>this.onBatchSuccess(e)}})},async onBatchSuccess(e={}){this.$panel.dialog.close(),this.stopSelecting(),await this.$panel.act({...e,redirect:null,reload:!1}),this.$panel.events.emit(`success`,e)}}}},i={extends:`k-form-dialog`,props:{ids:{type:Array,default:()=>[]}},data(){return{changed:[]}},created(){this.initial=Object.fromEntries(Object.keys(this.fields??{}).map(e=>[e,n(this.value?.[e])]))},methods:{onInput(e){for(let t in this.initial)this.changed.includes(t)===!1&&n(e?.[t])!==this.initial[t]&&this.changed.push(t);this.$emit(`input`,e)},onSubmit(){let e={};for(let t of this.changed)e[t]=this.value?.[t]??null;this.$emit(`submit`,{ids:this.ids,values:e})}},template:`
			<k-dialog
				ref="dialog"
				v-bind="$props"
				class="k-batch-fields-dialog"
				@cancel="$emit('cancel')"
				@submit="onSubmit"
			>
				<k-dialog-text v-if="text" :text="text" />
				<k-dialog-fields
					:fields="fields"
					:value="value"
					@input="onInput"
					@submit="onSubmit"
				/>
			</k-dialog>
		`};window.panel.plugin(`grommasdietz/batch-actions`,{components:{"k-batch-fields-dialog":i},use:[{install(e){for(let t of[`k-pagelist-field`,`k-filelist-field`]){let n=e.component(t);n&&e.component(t,r(n))}}}]})}