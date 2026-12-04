import pytest
import hmac
import hashlib
from app.services.laravel_client import LaravelClient

def test_signature_generation():
    client = LaravelClient(secret="test_secret_key")
    payload = '{"principal_id": 1, "message": "hello"}'
    timestamp = 1700000000
    
    sig = client._generate_signature(payload, timestamp)
    expected = hmac.new(b"test_secret_key", f"{timestamp}.{payload}".encode("utf-8"), hashlib.sha256).hexdigest()
    
    assert sig == expected
