"""Local-only upstream and HTTP tests. No real stations or external calls."""
import contextlib, http.server, json, os, pathlib, socket, subprocess, threading, time, urllib.request, urllib.error
ROOT = pathlib.Path(__file__).resolve().parents[1]
class Fixture(http.server.BaseHTTPRequestHandler):
    mode = 'normal'
    requests = []
    def log_message(self, *_): pass
    def do_GET(self):
        Fixture.requests.append(self.path)
        if self.path == '/status-json.xsl' and self.mode == 'redirect':
            self.send_response(302); self.send_header('Location','/forbidden'); self.end_headers(); return
        if self.path == '/status-json.xsl':
            content = (b'x' * 262145 if self.mode == 'large' else b'invalid json' if self.mode == 'bad' else json.dumps({'icestats':{'source':[{'mount':'/other','title':'Wrong'},{'mount':'/radio.mp3','title':'Artist - <img src=x onerror=alert(1)>','listeners':7}]}}).encode())
        elif self.path == '/7.html': content = b'3,1,3,100,3,128,Artist - Song, Remix'
        else: content = b'forbidden'
        self.send_response(200); self.send_header('Content-Length',str(len(content))); self.end_headers()
        with contextlib.suppress(BrokenPipeError,ConnectionResetError): self.wfile.write(content)

def free_port():
    with socket.socket() as s: s.bind(('127.0.0.1',0)); return s.getsockname()[1]

def fetch(base,path,method='GET'):
    try: r=urllib.request.urlopen(urllib.request.Request(base+path,method=method),timeout=10)
    except urllib.error.HTTPError as e: r=e
    with r: return r.status,r.headers,r.read()

def run():
    upstream=http.server.ThreadingHTTPServer(('127.0.0.1',0),Fixture)
    threading.Thread(target=upstream.serve_forever,daemon=True).start()
    port=free_port(); base=f'http://127.0.0.1:{port}'; origin=f'http://127.0.0.1:{upstream.server_port}'
    env=os.environ.copy(); env.update(ICECAST_STATUS_BASE=origin,SHOUTCAST_STATUS_BASE=origin,ICECAST_MOUNT='/radio.mp3',RADIO_NAME='Test <Radio>',RADIO_STREAM_URL='/radio.mp3',RADIO_METADATA_TYPE='icecast',ARTWORK_ENABLED='0')
    with subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',str(ROOT/'public')],env=env,stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL) as php:
        try:
            for _ in range(100):
                try: status,headers,body=fetch(base,'/'); break
                except OSError: time.sleep(.05)
            else: raise RuntimeError('PHP did not start')
            assert status==200 and b'Test &lt;Radio&gt;' in body and origin.encode() not in body
            assert 'unsafe-inline' not in headers['Content-Security-Policy'] and headers['X-Content-Type-Options']=='nosniff'
            # The PHP development server can return index.php for unknown paths.
            for private_path in ('/src/radio.php','/../src/radio.php','/.env'):
                code,_,private_body=fetch(base,private_path)
                assert code in (400,403,404) or (code==200 and private_body==body)
            before=len(Fixture.requests)
            assert fetch(base,'/api.php?url=http%3A%2F%2Fexample.invalid')[0]==400
            assert fetch(base,'/api.php?url%5B%5D=x')[0]==400
            assert fetch(base,'/api.php','POST')[0]==405
            assert len(Fixture.requests)==before
            status,headers,body=fetch(base,'/api.php'); assert status==200 and json.loads(body)['currentSong']=='<img src=x onerror=alert(1)>' and json.loads(body)['listeners']==7
            assert 'Access-Control-Allow-Origin' not in headers
            assert json.loads(fetch(base,'/nowplay.json.php')[2])['currentSong']=='Song, Remix'
            assert json.loads(fetch(base,'/itunes.php?term=test')[2])['resultCount']==0
            assert fetch(base,'/itunes.php?term%5B%5D=x')[0]==400
            for mode in ('redirect','large','bad'):
                Fixture.mode=mode; assert fetch(base,'/api.php')[0]==502,mode
            assert '/forbidden' not in Fixture.requests
            Fixture.mode='normal'
            if os.environ.get('BROWSER_TEST')=='1':
                from playwright.sync_api import sync_playwright
                with sync_playwright() as p:
                    with contextlib.closing(p.chromium.launch(executable_path=os.environ.get('CHROMIUM','/usr/bin/chromium'),args=['--no-sandbox'])) as browser:
                        page=browser.new_page(viewport={'width':390,'height':844}); errors=[]; dialogs=[]
                        page.on('pageerror',lambda error: errors.append(str(error)))
                        page.on('dialog',lambda dialog:(dialogs.append(dialog.message),dialog.dismiss()))
                        page.goto(base); page.locator('#currentSong').wait_for(); page.wait_for_function("document.getElementById('currentSong').textContent.includes('onerror')")
                        assert page.locator('#currentSong img').count()==0 and not dialogs
                        page.locator('#volume').fill('37'); assert page.locator('#volIndicator').inner_text()=='37 %'
                        page.reload(); assert page.locator('#volume').input_value()=='37'
                        assert not errors,errors
                        print('Chromium checks passed: XSS literal, volume persistence, no JS errors')
            print('HTTP integration checks passed: fixed origin, SSRF rejection, headers, mount, redirect, size limit, bad JSON, Shoutcast')
        finally:
            php.terminate(); php.wait(timeout=5); upstream.shutdown(); upstream.server_close()
if __name__=='__main__': run()
