"""Optional independent native ZBar decoder. Requires libzbar and Node; no external calls."""
import ctypes as C
from ctypes.util import find_library
import json, subprocess, pathlib
lib=find_library('zbar')
if not lib:
    raise SystemExit('libzbar not installed; this optional decoder test cannot run.')
z=C.CDLL(lib)
def bind(name, result, args):
    f=getattr(z,name); f.restype=result; f.argtypes=args; return f
ptr=C.c_void_p
scanner_create=bind('zbar_image_scanner_create',ptr,[])
scanner_destroy=bind('zbar_image_scanner_destroy',None,[ptr])
create=bind('zbar_image_create',ptr,[])
destroy=bind('zbar_image_destroy',None,[ptr])
fmt=bind('zbar_image_set_format',None,[ptr,C.c_ulong])
size=bind('zbar_image_set_size',None,[ptr,C.c_uint,C.c_uint])
setdata=bind('zbar_image_set_data',None,[ptr,ptr,C.c_ulong,ptr])
scan=bind('zbar_scan_image',C.c_int,[ptr,ptr])
sym=bind('zbar_image_first_symbol',ptr,[ptr])
getdata=bind('zbar_symbol_get_data',C.c_char_p,[ptr])
gettype=bind('zbar_symbol_get_type',C.c_int,[ptr])
scanner=scanner_create()
fixtures=json.loads(subprocess.check_output(['node',str(pathlib.Path(__file__).with_name('qr.test.cjs')),'--matrices']))
try:
    for f in fixtures:
        m=f['matrix']; scale=6; dim=(len(m)+8)*scale; pixels=bytearray([255])*(dim*dim)
        for y,row in enumerate(m):
            for x,v in enumerate(row):
                if v:
                    for dy in range(scale):
                        start=((y+4)*scale+dy)*dim+(x+4)*scale
                        pixels[start:start+scale]=b'\0'*scale
        arr=(C.c_ubyte*len(pixels)).from_buffer(pixels)
        image=create()
        fmt(image,int.from_bytes(b'Y800','little'));size(image,dim,dim);setdata(image,C.cast(arr,ptr),len(pixels),None)
        try:
            assert scan(scanner,image)>0, f['url']
            symbol=sym(image); assert symbol and gettype(symbol)==64
            assert getdata(symbol).decode()==f['url'],(getdata(symbol),f['url'])
            print('Decoded exactly:', f['url'])
        finally:destroy(image)
finally:scanner_destroy(scanner)
