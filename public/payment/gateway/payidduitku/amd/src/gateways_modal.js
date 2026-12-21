import Ajax from 'core/ajax';

export const process = async(component, paymentArea, itemId, description) => {
    const res = await Ajax.call([{
        methodname: 'paygw_payidduitku_create_transaction',
        args: {component, paymentarea: paymentArea, itemid: parseInt(itemId, 10), description},
    }])[0];
    window.location.href = res.redirecturl;
    return new Promise(() => {});
};
