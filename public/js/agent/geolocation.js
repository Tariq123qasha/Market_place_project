// إرسال الموقع كل 60 ثانية
class AgentGeolocation {
    constructor(url, csrfToken) {
        this.url = url;
        this.csrfToken = csrfToken;
        this.interval = null;
    }

    start(seconds = 60) {
        if (!navigator.geolocation) return;

        this.send(); // أول إرسال فوري
        this.interval = setInterval(() => this.send(), seconds * 1000);
    }

    stop() {
        if (this.interval) clearInterval(this.interval);
    }

    send() {
        if (document.visibilityState !== 'visible') return;

        navigator.geolocation.getCurrentPosition(
            pos => this.post(pos),
            err => console.warn('GPS:', err.message),
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 }
        );
    }

    post(pos) {
        fetch(this.url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken,
            },
            body: JSON.stringify({
                lat: pos.coords.latitude,
                lng: pos.coords.longitude,
                accuracy: Math.round(pos.coords.accuracy),
                speed: pos.coords.speed,
                heading: pos.coords.heading,
            }),
        }).catch(() => {});
    }
}

window.AgentGeolocation = AgentGeolocation;