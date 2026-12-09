/* OpenCV runs in an isolated worker, never in the page's DOM context. */
importScripts('/vendor/opencv.js');
let engine;
(async () => {
    try {
        engine = await self.cv;
        if (!engine.Mat) await new Promise(resolve => { engine.onRuntimeInitialized = resolve; });
        postMessage({ready:true});
    } catch { postMessage({error:'Không khởi tạo được bộ căn chỉnh camera.'}); }
})();
self.onmessage = event => {
    const {id,pixels,guide,ox,oy,scale} = event.data;
    const cv=engine, allocated=[];
    const track=mat=>{allocated.push(mat);return mat};
    let detected, message='Đưa đủ bốn góc vào khung, tránh chói sáng và nghiêng giấy tờ.';
    try {
        const source=track(cv.matFromImageData(pixels)),gray=track(new cv.Mat()),blurred=track(new cv.Mat()),edges=track(new cv.Mat());
        cv.cvtColor(source,gray,cv.COLOR_RGBA2GRAY);cv.GaussianBlur(gray,blurred,new cv.Size(5,5),0);cv.Canny(blurred,edges,45,130);
        const contours=track(new cv.MatVector()),hierarchy=track(new cv.Mat());
        cv.findContours(edges,contours,hierarchy,cv.RETR_LIST,cv.CHAIN_APPROX_SIMPLE);
        let largest=0;
        for(let i=0;i<contours.size();i++) {
            const contour=contours.get(i),polygon=new cv.Mat();
            try {
                cv.approxPolyDP(contour,polygon,0.02*cv.arcLength(contour,true),true);
                const area=cv.contourArea(polygon);
                if(polygon.rows!==4 || !cv.isContourConvex(polygon) || area<guide.width*guide.height*.7 || area<=largest) continue;
                const rect=cv.boundingRect(polygon),tolerance=32;
                const points=Array.from({length:4},(_,j)=>({x:polygon.data32S[j*2],y:polygon.data32S[j*2+1]}));
                const corners=[{x:guide.x,y:guide.y},{x:guide.x+guide.width,y:guide.y},{x:guide.x+guide.width,y:guide.y+guide.height},{x:guide.x,y:guide.y+guide.height}];
                if(!corners.every(c=>points.some(p=>Math.hypot(p.x-c.x,p.y-c.y)<tolerance))) continue;
                if(rect.x<ox || rect.y<oy || rect.x+rect.width>640-ox || rect.y+rect.height>480-oy) continue;
                const roi=gray.roi(rect),lap=new cv.Mat(),mean=new cv.Mat(),deviation=new cv.Mat();
                try {
                    cv.Laplacian(roi,lap,cv.CV_64F);cv.meanStdDev(lap,mean,deviation);
                    const sharpness=deviation.doubleAt(0,0)**2,brightness=cv.mean(roi)[0];
                    if(sharpness<45){message='Ảnh đang mờ. Giữ máy cố định và lấy nét vào giấy tờ.';continue;}
                    if(brightness<55 || brightness>245){message='Điều chỉnh ánh sáng, tránh quá tối hoặc chói.';continue;}
                    detected={...rect,scale,ox,oy};largest=area;
                } finally {roi.delete();lap.delete();mean.delete();deviation.delete();}
            } finally {contour.delete();polygon.delete();}
        }
    } catch { message='Chưa phân tích được khung. Thử giữ máy cố định hoặc tải ảnh có sẵn.'; }
    finally { for(const mat of allocated.reverse()) mat.delete(); }
    postMessage({id,detected,message});
};
