"""Serve the private API over both Railway address families."""
import os
import socket

import uvicorn

if __name__ == "__main__":
    port = int(os.getenv("PORT", "8000"))
    config = uvicorn.Config("ai_api_app:app", port=port)
    with socket.create_server(("::", port), family=socket.AF_INET6, dualstack_ipv6=True) as listener:
        uvicorn.Server(config).run(sockets=[listener])
