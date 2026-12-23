import Alpine from '@alpinejs/csp';

window.Alpine = Alpine;

Alpine.data('togglePanel', () => ({
    open: false,

    init() {
        if (this.$el.dataset.defaultOpen === 'true') {
            this.open = true;
        }
    },

    isClosed() {
        return !this.open;
    },

    toggle() {
        this.open = !this.open;
    },

    show() {
        this.open = true;
    },

    close() {
        this.open = false;
    },

    asideClass() {
        return this.open ? 'block' : 'hidden lg:block';
    },
}));

Alpine.data('cartDrawer', () => ({
    mobileMenuOpen: false,
    drawerOpen: false,

    isMenuClosed() {
        return !this.mobileMenuOpen;
    },

    toggleMenu() {
        this.mobileMenuOpen = !this.mobileMenuOpen;
    },

    openDrawer() {
        this.drawerOpen = true;
        this.mobileMenuOpen = false;
    },

    closeDrawer() {
        this.drawerOpen = false;
    },
}));

Alpine.data('productGallery', () => ({
    activeUrl: '',

    init() {
        this.activeUrl = this.$el.dataset.initialUrl || '';
    },

    select(event) {
        const url = event.currentTarget?.dataset?.url;
        if (url) {
            this.activeUrl = url;
        }
    },
}));

Alpine.data('qtyStepper', () => ({
    qty: 1,

    init() {
        const initial = Number(this.$el.dataset.initialQty || 1);
        this.qty = Number.isFinite(initial) && initial >= 1 ? initial : 1;
    },

    decrement() {
        if (this.qty > 1) {
            this.qty--;
        }
    },

    increment() {
        if (this.qty < 99) {
            this.qty++;
        }
    },
}));

Alpine.data('storefrontTabs', () => ({
    activeTab: 'featured',

    setTab(event) {
        const tab = event.currentTarget?.dataset?.tab;
        if (tab) {
            this.activeTab = tab;
        }
    },

    isFeatured() {
        return this.activeTab === 'featured';
    },

    isUsed() {
        return this.activeTab === 'used_phone';
    },

    isRepaired() {
        return this.activeTab === 'repaired_phone';
    },

    isComponent() {
        return this.activeTab === 'component';
    },

    tabClassFor(tab) {
        return this.activeTab === tab
            ? 'bg-[#111315] text-white border-[#111315]'
            : 'bg-white text-stone-700 border-[#E4E1D8] hover:border-stone-400';
    },

    featuredTabClass() {
        return this.tabClassFor('featured');
    },

    usedTabClass() {
        return this.tabClassFor('used_phone');
    },

    repairedTabClass() {
        return this.tabClassFor('repaired_phone');
    },

    componentTabClass() {
        return this.tabClassFor('component');
    },
}));

Alpine.data('gradeExplorer', () => ({
    activeGrade: 'mint',

    setGrade(event) {
        const grade = event.currentTarget?.dataset?.grade;
        if (grade) {
            this.activeGrade = grade;
        }
    },

    isMint() {
        return this.activeGrade === 'mint';
    },

    isGood() {
        return this.activeGrade === 'good';
    },

    isRefurbished() {
        return this.activeGrade === 'refurbished';
    },

    isOem() {
        return this.activeGrade === 'oem';
    },
}));

Alpine.data('productTypeForm', () => ({
    productType: 'used_phone',

    init() {
        this.productType = this.$el.dataset.initialType || 'used_phone';
    },

    onTypeChange(event) {
        this.productType = event.target.value;
    },

    isPhone() {
        return this.productType === 'used_phone' || this.productType === 'repaired_phone';
    },

    isRepaired() {
        return this.productType === 'repaired_phone';
    },

    isComponent() {
        return this.productType === 'component';
    },
}));

Alpine.data('checkoutAddressForm', () => ({
    useSaved: false,

    init() {
        const checked = this.$el.querySelector('input[name="address_id"]:checked');
        if (checked && checked.value !== '') {
            this.useSaved = true;
        }
    },

    selectSaved() {
        this.useSaved = true;
    },

    selectNew() {
        this.useSaved = false;
    },

    showNewAddressFields() {
        return !this.useSaved;
    },
}));

Alpine.data('razorpayCheckout', () => ({
    openModal() {
        if (typeof window.Razorpay === 'undefined') {
            alert('Razorpay script could not load. Please check your internet connection and refresh.');
            return;
        }

        const ds = this.$el.dataset;
        const form = this.$refs.verifyForm;
        const inputOrderId = this.$refs.inputOrderId;
        const inputPaymentId = this.$refs.inputPaymentId;
        const inputSignature = this.$refs.inputSignature;

        const rzp = new window.Razorpay({
            key: ds.key,
            amount: Number(ds.amount),
            currency: ds.currency || 'INR',
            name: ds.name || 'Divya Shree Enterprises',
            description: ds.description || 'Prepaid Hardware Order',
            order_id: ds.orderId,
            prefill: {
                name: ds.prefillName || '',
                email: ds.prefillEmail || '',
                contact: ds.prefillContact || '',
            },
            theme: {
                color: '#EA580C',
            },
            handler(response) {
                inputOrderId.value = response.razorpay_order_id;
                inputPaymentId.value = response.razorpay_payment_id;
                inputSignature.value = response.razorpay_signature;
                form.submit();
            },
        });

        rzp.open();
    },
}));

Alpine.data('testimonialCarousel', () => ({
    page: 0,

    isPageZero() {
        return this.page === 0;
    },

    isPageOne() {
        return this.page === 1;
    },

    nextPage() {
        this.page = this.page === 0 ? 1 : 0;
    },

    prevPage() {
        this.page = this.page === 1 ? 0 : 1;
    },

    counterLabel() {
        return this.page === 0 ? '01 / 02' : '02 / 02';
    },

    progressClass() {
        return this.page === 0 ? 'w-1/2' : 'w-full';
    },
}));

Alpine.data('faqAccordion', () => ({
    openId: 'gst-payments',

    toggleFaq(event) {
        const id = event.currentTarget?.dataset?.faqId;
        if (!id) {
            return;
        }
        this.openId = this.openId === id ? '' : id;
    },

    isOpenGst() {
        return this.openId === 'gst-payments';
    },

    isOpenQc() {
        return this.openId === 'qc-warranty';
    },

    isOpenGrading() {
        return this.openId === 'grading-spares';
    },

    isOpenTracking() {
        return this.openId === 'order-tracking';
    },
}));

Alpine.data('userMenu', () => ({
    open: false,

    toggle() {
        this.open = !this.open;
    },

    close() {
        this.open = false;
    },
}));

Alpine.start();
