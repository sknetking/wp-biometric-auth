(function(){
    // admin/profile-side registration flow
    async function addBiometric(){
        const r = await fetch(WPBA.ajaxurl + '?action=wpba_register_options', {method:'POST', credentials:'same-origin'});
        const j = await r.json();
        if (!j.success){ alert('Error: '+j.data); return; }
        const options = j.data;
        // convert ArrayBuffer-like fields
        options.publicKey.challenge = new Uint8Array(options.publicKey.challenge).buffer;
        options.publicKey.user.id = new Uint8Array(options.publicKey.user.id).buffer;
        let cred;
        try {
            cred = await navigator.credentials.create(options);
        } catch (e) {
            alert('Create failed: '+e);
            return;
        }
        // send attestation to server
        const clientDataJSON = arrayBufferToBase64(cred.response.clientDataJSON);
        const attestationObject = arrayBufferToBase64(cred.response.attestationObject);
        const id = cred.id;
        const payload = { id, rawId: arrayBufferToBase64(cred.rawId), response:{ clientDataJSON, attestationObject }, type:cred.type };
        const res = await fetch(WPBA.ajaxurl + '?action=wpba_register_complete', {
            method:'POST', credentials:'same-origin',
            body: JSON.stringify(payload),
            headers: {'Content-Type':'application/json'}
        });
        const jr = await res.json();
        if (jr.success){ alert('Registered successfully.'); location.reload(); } else alert('Register error: '+jr.data);
    }

    function arrayBufferToBase64(buf){
        const bytes = new Uint8Array(buf);
        let binary = '';
        for (let i=0;i<bytes.byteLength;i++) binary += String.fromCharCode(bytes[i]);
        return btoa(binary).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');
    }

    document.addEventListener('click', function(e){
        if (e.target && e.target.id === 'wpba-add-biometric'){
            e.preventDefault();
            addBiometric();
        }
    });
})();
