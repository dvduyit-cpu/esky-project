(() => {
    'use strict';
    const course = document.getElementById('enrollment-course');
    const schedules = document.querySelector('.schedule-options');
    if (course && schedules) {
        const updateSchedule = () => {
            const basic = course.selectedOptions[0]?.dataset.basic === '1';
            schedules.hidden = !basic;
            schedules.querySelectorAll('input').forEach(input => { input.required = basic; input.disabled = !basic; });
        };
        course.addEventListener('change', updateSchedule);
        updateSchedule();
    }
    const form = document.getElementById('application-form');
    if (!form) return;
    const $ = id => document.getElementById(id);
    const kind = $('document-kind');
    const identity = $('app-identity');
    const result = $('document-check-result');
    const token = $('verification-token');
    const checkButton = $('check-document');
    const previews = new Map();
    let revision = 0;
    function invalidate() {
        revision++;
        token.value = '';
        result.textContent = 'Thông tin hoặc ảnh đã thay đổi. Vui lòng đối chiếu lại trước khi gửi.';
        result.dataset.state = '';
    }
    function updateKind() {
        const birth = kind.value === 'birth_certificate';
        $('identity-fields').hidden = birth;
        $('identity-check-panel').hidden = birth;
        $('birth-review-note').hidden = !birth;
        ['identity_front','identity_back','app-identity'].forEach(id => { $(id).required = !birth; $(id).disabled = birth; });
        $('birth_certificate').required = birth;
        $('birth-required').textContent = birth ? '*' : '(bổ sung nếu cần)';
        $('manual-review').disabled = birth;
        invalidate();
    }
    kind.addEventListener('change', updateKind);
    updateKind();
    ['app-name','app-birth-date','app-identity'].forEach(id => $(id).addEventListener('input', invalidate));
    for (const id of ['identity_front','identity_back','birth_certificate']) {
        $(id).addEventListener('change', () => {
            const input = $(id), preview = $(`preview-${id}`), file = input.files[0];
            if (previews.has(id)) URL.revokeObjectURL(previews.get(id));
            preview.replaceChildren();
            if (file && file.size > 5 * 1024 * 1024) {
                input.value = ''; preview.textContent = 'Tệp vượt quá 5 MB. Vui lòng chọn ảnh nhỏ hơn.';
            } else if (file?.type.startsWith('image/')) {
                const url = URL.createObjectURL(file), image = new Image();
                previews.set(id, url); image.src = url; image.alt = 'Ảnh giấy tờ đã chọn'; preview.append(image);
            } else preview.textContent = file ? `Đã chọn PDF: ${file.name}` : 'Chưa chọn tệp';
            invalidate();
        });
    }
    checkButton.addEventListener('click', async () => {
        for (const id of ['app-name','app-birth-date','app-identity','identity_front','app-consent']) {
            if (!$(id).reportValidity()) return;
        }
        const data = new FormData();
        ['name','birth_date','identity','consent','_token'].forEach(name => data.set(name, form.elements[name].value));
        data.set('identity_front', $('identity_front').files[0]);
        const currentRevision = revision;
        checkButton.disabled = true; result.textContent = 'Đang đọc giấy tờ và đối chiếu, vui lòng chờ…';
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 55000);
        try {
            const response = await fetch('/nop-ho-so/doi-chieu', { method:'POST', body:data,
                headers:{Accept:'application/json'}, credentials:'same-origin', signal:controller.signal });
            const payload = await response.json();
            if (!response.ok) throw new Error(response.status === 429 ? 'Bạn đã kiểm tra nhiều lần. Vui lòng chờ một phút.' : payload.message || 'Không đối chiếu được giấy tờ.');
            if (currentRevision !== revision) { result.textContent = 'Thông tin đã thay đổi trong lúc đọc ảnh. Vui lòng đối chiếu lại.'; return; }
            token.value = payload.token;
            result.replaceChildren();
            const message = document.createElement('p'); message.textContent = payload.message; result.append(message);
            const names = {name:'Họ và tên',birth_date:'Ngày sinh',identity:'Số căn cước'};
            const states = {matched:'Khớp văn bản', mismatch:'Chưa khớp',unreadable:'Chưa đọc rõ'};
            for (const [key, state] of Object.entries(payload.checks || {})) {
                const line = document.createElement('div'); line.textContent = `${names[key]}: ${states[state] || 'Chưa đối chiếu'}`; result.append(line);
            }
            result.dataset.state = payload.status;
        } catch (error) {
            token.value = ''; result.textContent = error.name === 'AbortError' ? 'Đọc ảnh mất quá nhiều thời gian. Hãy chụp lại hoặc chọn duyệt thủ công.' : error.message;
        } finally { clearTimeout(timeout); checkButton.disabled = false; }
    });

    const dialog = $('document-camera'), video = $('camera-video'), canvas = $('camera-canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently:true });
    const capture = $('camera-capture'), status = $('camera-status');
    let stream, cv, timer, target, best, stable = 0, previous, lastFrame = 0, busy = false;
    let enginePromise;
    const pendingFrames = new Map();
    let frameId = 0, runId = 0;
    function loadEngine() {
        if (!enginePromise) enginePromise = new Promise((resolve, reject) => {
            const worker = new Worker('/camera-worker');
            const timeout = setTimeout(() => { worker.terminate(); enginePromise = null; reject(new Error('Bộ căn chỉnh tải quá lâu. Hãy thử lại hoặc tải ảnh có sẵn.')); }, 25000);
            worker.onmessage = event => {
                if (event.data.ready) { clearTimeout(timeout); resolve(worker); }
                else if (event.data.error) { clearTimeout(timeout); enginePromise = null; reject(new Error(event.data.error)); }
                else if (event.data.id) { pendingFrames.get(event.data.id)?.(event.data); pendingFrames.delete(event.data.id); }
            };
            worker.onerror = () => { clearTimeout(timeout); enginePromise = null; reject(new Error('Không tải được bộ căn chỉnh. Vui lòng tải ảnh có sẵn.')); };
        });
        return enginePromise;
    }
    function detectInWorker(data) {
        return new Promise((resolve, reject) => {
            const id = ++frameId;
            const timeout = setTimeout(() => { pendingFrames.delete(id); reject(new Error('Analysis timeout')); }, 5000);
            pendingFrames.set(id, value => { clearTimeout(timeout); resolve(value); });
            cv.postMessage({...data,id}, [data.pixels.data.buffer]);
        });
    }
    function stop() {
        runId++; busy = false; clearTimeout(timer); stream?.getTracks().forEach(track => track.stop()); stream = null;
        video.srcObject = null; best = null; stable = 0; previous = null; capture.disabled = true;
    }
    $('camera-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', stop);
    dialog.addEventListener('cancel', stop);
    window.addEventListener('pagehide', stop);
    document.addEventListener('visibilitychange', () => { if (document.hidden && dialog.open) dialog.close(); });
    document.querySelectorAll('.camera-open').forEach(button => button.addEventListener('click', async () => {
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            result.textContent = 'Camera cần HTTPS hoặc localhost. Bạn có thể tải ảnh có sẵn bằng ô chọn tệp.';
            result.scrollIntoView({block:'center',behavior:'smooth'}); return;
        }
        stop(); const opening=runId; target = button.dataset.target; dialog.showModal();
        $('camera-title').textContent = target === 'birth_certificate' ? 'Chụp giấy khai sinh' : (target === 'identity_front' ? 'Chụp mặt trước căn cước' : 'Chụp mặt sau căn cước');
        status.textContent = 'Đang chuẩn bị bộ căn chỉnh và xin quyền camera…';
        try {
            cv = await loadEngine();
            if (!dialog.open || opening!==runId) return;
            const media = await navigator.mediaDevices.getUserMedia({ audio:false,video:{facingMode:{ideal:'environment'},width:{ideal:1920},height:{ideal:1080}} });
            if (!dialog.open || opening!==runId) { media.getTracks().forEach(track => track.stop()); return; }
            stream = media; video.srcObject = media; await video.play();
            status.textContent = 'Đưa đủ bốn góc giấy tờ vào khung. Giữ máy ổn định.';
            analyze();
        } catch (error) {
            if (opening!==runId) return;
            stop(); status.textContent = error.name === 'NotAllowedError' ? 'Bạn chưa cho phép camera. Hãy cấp quyền hoặc tải ảnh có sẵn.' : error.name === 'NotFoundError' ? 'Không tìm thấy camera. Vui lòng tải ảnh có sẵn.' : error.message;
        }
    }));
    function frame() {
        if (target === 'birth_certificate') return {x:200,y:55,width:240,height:340};
        return {x:70,y:82,width:500,height:316};
    }
    async function analyze() {
        if (!dialog.open || !stream || busy) return;
        if (video.readyState < 2) { timer=setTimeout(analyze,150); return; }
        busy = true;
        const scale = Math.min(640/video.videoWidth,480/video.videoHeight);
        const ox=(640-video.videoWidth*scale)/2, oy=(480-video.videoHeight*scale)/2;
        ctx.fillStyle='#0b1728';ctx.fillRect(0,0,640,480);
        ctx.drawImage(video,ox,oy,video.videoWidth*scale,video.videoHeight*scale);
        const guide=frame(), run=runId;
        let detected, message;
        try {
            const response = await detectInWorker({pixels:ctx.getImageData(0,0,640,480),guide,ox,oy,scale});
            detected = response.detected; message = response.message;
        } catch { message='Chưa phân tích được khung. Thử giữ máy cố định hoặc tải ảnh có sẵn.'; }
        finally { busy=false; }
        if(run!==runId || !dialog.open || !stream) return;
        if(detected) {
            stable=previous && Math.abs(previous.x-detected.x)+Math.abs(previous.y-detected.y)+Math.abs(previous.width-detected.width)<15 ? stable+1 : 1;
            previous=detected;best=stable>=5 ? detected : null;
            message=best ? 'Đã vào đúng khung và đủ ổn định. Bạn có thể bấm chụp.' : 'Đã thấy bốn góc. Giữ ổn định thêm một chút…';
        } else {stable=0;previous=null;best=null;}
        lastFrame=performance.now();capture.disabled=!best;status.textContent=message;
        ctx.strokeStyle=best?'#36e3a4':'#ffffff';ctx.lineWidth=4;ctx.setLineDash([18,8]);ctx.strokeRect(guide.x,guide.y,guide.width,guide.height);ctx.setLineDash([]);
        timer=setTimeout(analyze,200);
    }
    capture.addEventListener('click', async () => {
        if(!best || performance.now()-lastFrame>500) {capture.disabled=true;return;}
        capture.disabled=true;
        const bounds={...best}, crop=document.createElement('canvas'), capturedRun=runId, capturedTarget=target;
        const sx=(bounds.x-bounds.ox)/bounds.scale,sy=(bounds.y-bounds.oy)/bounds.scale;
        const sw=bounds.width/bounds.scale,sh=bounds.height/bounds.scale;
        crop.width=Math.round(sw);crop.height=Math.round(sh);
        crop.getContext('2d').drawImage(video,sx,sy,sw,sh,0,0,crop.width,crop.height);
        const blob=await new Promise(resolve=>crop.toBlob(resolve,'image/jpeg',.94));
        if(!blob || !dialog.open || capturedRun!==runId) return;
        const file=new File([blob],`${capturedTarget}-${Date.now()}.jpg`,{type:'image/jpeg'}), transfer=new DataTransfer();
        transfer.items.add(file);$(capturedTarget).files=transfer.files;$(capturedTarget).dispatchEvent(new Event('change',{bubbles:true}));dialog.close();
    });
})();
