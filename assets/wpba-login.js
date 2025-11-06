(function(){
    // Login page flow
    async function startLogin(){
        const formdata = new FormData();
        formdata.append('action','wpba_auth_options');
        
        const r = await fetch(WPBA_LOGIN.ajax_url, {method:'POST', body:formdata});
        const j = await r.json();
        if (!j.success){ 
            alert('Error: ' + j.data); 
            return; 
        }

        const options = j.data.publicKey;
        // convert challenge and allowCredentials to ArrayBuffers
        options.challenge = new Uint8Array(options.challenge).buffer;
        if (options.allowCredentials){
            options.allowCredentials = options.allowCredentials.map(c=>{
                return { type:c.type, id: new Uint8Array(c.id).buffer };
            });
        }

        let assertion;
        try {
            assertion = await navigator.credentials.get({ publicKey: options });
        } catch (e){
            alert('Biometric authentication failed: ' + e);
            return;
        }

        const clientDataJSON = arrayBufferToBase64(assertion.response.clientDataJSON);
        const authenticatorData = arrayBufferToBase64(assertion.response.authenticatorData);
        const signature = arrayBufferToBase64(assertion.response.signature);
        const id = assertion.id;

        const payload = {
            id,
            rawId: arrayBufferToBase64(assertion.rawId),
            response: { clientDataJSON, authenticatorData, signature },
            type: assertion.type
        };

        const res = await fetch(WPBA_LOGIN.ajax_url + '?action=wpba_auth_complete', {
            method:'POST',
            credentials:'same-origin',
            body: JSON.stringify(payload),
            headers: {'Content-Type':'application/json'}
        });

        const jr = await res.json();
        if (jr.success){
            // success -> redirect or reload
            location.href = WPBA_LOGIN.redirect_url || location.href;
        } else {
            alert('Authentication failed: ' + jr.data);
        }
    }

    function arrayBufferToBase64(buf){
        const bytes = new Uint8Array(buf);
        let binary = '';
        for (let i = 0; i < bytes.byteLength; i++) binary += String.fromCharCode(bytes[i]);
        return btoa(binary)
            .replace(/\+/g, '-')
            .replace(/\//g, '_')
            .replace(/=+$/, '');
    }

    document.addEventListener('click', function(e){
        if (e.target && e.target.id === 'wpba-login-button'){
            e.preventDefault();
            startLogin();
        }
    });

    // insert button into login form when page loads
    document.addEventListener('DOMContentLoaded', function(){
        const form = document.getElementById('loginform');
        if (!form) return;
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.id = 'wpba-login-button';
        btn.className = 'button button-primary';
//         btn.textContent = 'Login with Biometric';
        form.appendChild(document.createElement('br'));
        form.appendChild(btn);
    });
})();