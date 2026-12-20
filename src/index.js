/**
 * The Panel part of the batch actions:
 *
 * - `k-pagelist-field` and `k-filelist-field` get a button for each
 *   action in their batch selection and open its dialog with the IDs
 * - `k-batch-fields-dialog` only submits the fields the editor changed
 *
 * The list fields are extended once all plugin components are installed,
 * on top of what other plugins registered under the same names, such as
 * `open: drawer` from kirby-blueprint-open. The Panel keeps one component per
 * name, so registering them as components would replace those.
 */
(() => {
	/**
	 * Actions besides deletion, in the order of their buttons
	 */
	const ACTIONS = ["status", "fields"];

	/**
	 * Finds a computed property of a component or its parents,
	 * in the order Vue merges them: own, mixins, then extends
	 */
	const computedOf = (options, name) => {
		if (!options || typeof options !== "object") {
			return null;
		}

		const own = options.computed?.[name];

		if (own) {
			return typeof own === "function" ? own : own.get;
		}

		for (const mixin of [...(options.mixins ?? [])].reverse()) {
			const found = computedOf(mixin, name);

			if (found) {
				return found;
			}
		}

		return computedOf(options.extends, name);
	};

	/**
	 * Empty values compare equal, so a field that
	 * normalizes its empty value has not been changed
	 */
	const normalize = (value) => {
		if (
			value === undefined ||
			value === null ||
			value === "" ||
			value === false ||
			(typeof value === "object" && Object.keys(value).length === 0)
		) {
			return "";
		}

		return JSON.stringify(value);
	};

	/**
	 * Adds the batch actions to a list field component
	 */
	const batchActions = (parent) => {
		const items = computedOf(parent, "items");
		const buttons = computedOf(parent, "batchEditingButtons");

		return {
			extends: parent,
			props: {
				/**
				 * Actions from the `batch` option:
				 * `{ delete, status: { label, icon, theme }, fields: { label, icon, theme } }`
				 */
				batchActions: {
					type: Object,
					default: () => ({})
				}
			},
			computed: {
				batchEditingButtons() {
					const native = buttons?.call(this) ?? [];

					if (this.hasBatchActions === false) {
						return native;
					}

					const count = this.selected.length;
					const disabled = (action) =>
						count === 0 ||
						this.isProcessing === true ||
						this.batchSelection.some(
							(item) => this.allowsBatch(item, action) === false
						);

					const result = [];
					const remove = native.find((button) => button.icon === "trash");
					const cancel = native.find((button) => button.icon === "cancel");

					// no button if none of the entries can be deleted
					if (
						remove &&
						this.items.some((item) => this.allowsBatch(item, "delete"))
					) {
						result.push({ ...remove, disabled: disabled("delete") });
					}

					for (const action of ACTIONS) {
						const button = this.batchActions[action];

						if (button) {
							result.push({
								disabled: disabled(action),
								icon: button.icon,
								text: `${button.label} (${count})`,
								theme: button.theme,
								click: () => this.openBatchDialog(action),
								responsive: true
							});
						}
					}

					if (cancel) {
						result.push(cancel);
					}

					return result;
				},
				/**
				 * Selected entries of the current page.
				 * The server checks every selected entry.
				 */
				batchSelection() {
					return this.items.filter((item) => this.selected.includes(item.id));
				},
				hasBatchActions() {
					return ACTIONS.some((action) => Boolean(this.batchActions?.[action]));
				},
				items() {
					const entries = items?.call(this) ?? [];

					if (this.hasBatchActions === false) {
						return entries;
					}

					// an entry is selectable for any action it allows
					return entries.map((item) => ({
						...item,
						selectable:
							this.isSelecting === true &&
							["delete", ...ACTIONS].some((action) =>
								this.allowsBatch(item, action)
							)
					}));
				}
			},
			methods: {
				allowsBatch(item, action) {
					const permissions = item.permissions ?? {};

					switch (action) {
						case "delete":
							return (
								this.batchActions.delete === true &&
								permissions.delete === true &&
								this.state.pagination.total > (this.min ?? 0)
							);
						case "status":
							return (
								Boolean(this.batchActions.status) &&
								permissions.changeStatus === true
							);
						case "fields":
							return (
								Boolean(this.batchActions.fields) &&
								permissions.update === true
							);
						default:
							return false;
					}
				},
				openBatchDialog(action) {
					if (this.selected.length === 0) {
						return;
					}

					return this.$panel.dialog.open(
						`${this.endpoints.field}/batch/${action}`,
						{
							query: { ids: JSON.stringify(this.selected) },
							on: {
								// a batch that failed halfway has changed some entries
								closed: () => this.refresh(),
								success: (response) => this.onBatchSuccess(response)
							}
						}
					);
				},
				async onBatchSuccess(response = {}) {
					this.$panel.dialog.close();
					this.stopSelecting();

					// keep the view with its unsaved changes and open drawers,
					// the events refresh the lists
					await this.$panel.act({ ...response, redirect: null, reload: false });
					this.$panel.events.emit("success", response);
				}
			}
		};
	};

	/**
	 * The form dialog of the field action. It submits the IDs and
	 * only the fields the editor changed, so the other fields keep
	 * the different values of the selected entries.
	 */
	const fieldsDialog = {
		extends: "k-form-dialog",
		props: {
			ids: {
				type: Array,
				default: () => []
			}
		},
		data() {
			return {
				changed: []
			};
		},
		created() {
			this.initial = Object.fromEntries(
				Object.keys(this.fields ?? {}).map((name) => [
					name,
					normalize(this.value?.[name])
				])
			);
		},
		methods: {
			onInput(value) {
				for (const name in this.initial) {
					if (
						this.changed.includes(name) === false &&
						normalize(value?.[name]) !== this.initial[name]
					) {
						this.changed.push(name);
					}
				}

				this.$emit("input", value);
			},
			onSubmit() {
				const values = {};

				// a field stays changed once touched, so it can be
				// set back to empty for entries with different values
				for (const name of this.changed) {
					values[name] = this.value?.[name] ?? null;
				}

				this.$emit("submit", { ids: this.ids, values });
			}
		},
		template: `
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
		`
	};

	window.panel.plugin("grommasdietz/batch-actions", {
		components: {
			"k-batch-fields-dialog": fieldsDialog
		},
		use: [
			{
				install(app) {
					for (const name of ["k-pagelist-field", "k-filelist-field"]) {
						const parent = app.component(name);

						if (parent) {
							app.component(name, batchActions(parent));
						}
					}
				}
			}
		]
	});
})();
